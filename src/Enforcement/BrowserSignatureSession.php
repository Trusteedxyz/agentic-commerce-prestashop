<?php

declare(strict_types=1);

namespace Trusteed\Enforcement;

/**
 * Arrastra, dentro de la sesión del comprador, una firma RFC 9421 que la API ya dio por `verified`, para que
 * el pedido conserve la atribución aunque la petición final de envío no vaya firmada.
 *
 * Reglas: solo `verified` se guarda; `spoofed` borra lo guardado; unverified/error/skipped no tocan nada;
 * otro agente sustituye; TTL de {@see SESSION_TTL_SECONDS}; la fila es del carrito Y de su titular
 * (id_guest o id_customer del propio carrito, leídos del servidor, nunca de la petición); y como mucho
 * {@see MAX_VERIFICATIONS} llamadas a la API por carrito y ventana de {@see WINDOW_SECONDS}.
 * Nada que el cliente envíe (cookie, cabecera, GET/POST) entra aquí: solo el resultado de la API.
 */
final class BrowserSignatureSession
{
    public const SESSION_TTL_SECONDS = 1800;
    public const MAX_VERIFICATIONS   = 10;
    public const WINDOW_SECONDS      = 600;
    /** Días que se conserva la fila de una firma usada en un pedido (mismo plazo que CartAgentStorage::RETENTION_DAYS). */
    public const USED_RETENTION_DAYS = 30;
    public const SOURCE_ORDER        = 'order_request';
    public const SOURCE_EARLIER      = 'earlier_request_in_session';

    private BrowserSignatureStore $store;
    /** @var \Closure(): int */
    private \Closure $clock;

    public function __construct(?BrowserSignatureStore $store = null, ?\Closure $clock = null)
    {
        $this->store = $store ?? new DbBrowserSignatureStore();
        $this->clock = $clock ?? static fn (): int => time();
    }

    /** @param array<string,mixed> $server */
    public static function hasSignatureHeaders(array $server): bool
    {
        foreach (['HTTP_SIGNATURE', 'HTTP_SIGNATURE_INPUT', 'HTTP_SIGNATURE_AGENT'] as $k) {
            if (!isset($server[$k]) || !is_string($server[$k]) || $server[$k] === '') {
                return false;
            }
        }

        return true;
    }

    /** Verificación temprana (hook de front): solo si la petición trae las tres cabeceras y queda cupo. */
    public function observe(array $server, ?object $cart, int $shopId, BrowserAgentSignature $sig): void
    {
        if ($cart === null || (int) ($cart->id ?? 0) <= 0 || !self::hasSignatureHeaders($server) || $sig->mode($shopId) === 'off') {
            return;
        }
        if (!$this->allowVerification($cart, $shopId)) {
            return;
        }
        $this->apply($sig->resolveFromServer($server, $shopId), $cart, $shopId);
    }

    /** Cuenta una verificación; false si el carrito ya agotó su cupo en la ventana. */
    public function allowVerification(object $cart, int $shopId): bool
    {
        $now = ($this->clock)();
        $this->store->purge($now, self::WINDOW_SECONDS, self::USED_RETENTION_DAYS * 86400);
        $row = $this->rowFor($cart, $shopId, $now);
        if ($now - $row['windowStart'] >= self::WINDOW_SECONDS) {
            $row['attempts']    = 0;
            $row['windowStart'] = $now;
        }
        if ($row['attempts'] >= self::MAX_VERIFICATIONS) {
            return false;
        }
        $row['attempts']++;
        $this->store->save($row);

        return true;
    }

    /** @param array{status?:string,provider?:string,keyId?:string,identity?:string}|null $result */
    public function apply(?array $result, object $cart, int $shopId): void
    {
        $status = (string) ($result['status'] ?? '');
        if ($result === null || ($status !== 'verified' && $status !== 'spoofed') || (int) ($cart->id ?? 0) <= 0) {
            return;
        }
        $now = ($this->clock)();
        $row = $this->rowFor($cart, $shopId, $now);
        if ($status === 'spoofed') {
            $row['result'] = $row['verifiedAt'] = $row['expiresAt'] = null;
        } elseif (strncmp((string) ($result['identity'] ?? ''), 'wba:', 4) === 0) {
            $row['result'] = [
                'status'   => 'verified',
                'provider' => substr((string) ($result['provider'] ?? ''), 0, 200),
                'keyId'    => substr((string) ($result['keyId'] ?? ''), 0, 200),
                'identity' => substr((string) $result['identity'], 0, 600),
            ];
            $row['verifiedAt'] = $now;
            $row['expiresAt']  = $now + self::SESSION_TTL_SECONDS;
        } else {
            return;
        }
        $this->store->save($row);
    }

    /** @return array{status:string,provider:string,keyId:string,identity:string,source:string,verifiedAt:string}|null */
    public function recall(object $cart, int $shopId): ?array
    {
        $cartId = (int) ($cart->id ?? 0);
        $row    = $cartId > 0 ? $this->store->find($cartId, $shopId) : null;
        if ($row === null || $row['result'] === null || !self::sameHolder($row, $cart)) {
            return null;
        }
        $now = ($this->clock)();
        if ($row['expiresAt'] === null || $now >= $row['expiresAt']) {
            $row['result'] = $row['verifiedAt'] = $row['expiresAt'] = null;
            $this->store->save($row);

            return null;
        }

        return $row['result'] + ['source' => self::SOURCE_EARLIER, 'verifiedAt' => gmdate('Y-m-d\TH:i:s\Z', (int) $row['verifiedAt'])];
    }

    /** Anota en la fila que su firma se usó para un pedido (aún sin id de pedido; lo pone {@see linkOrder}). */
    public function markUsed(object $cart, int $shopId, string $source): void
    {
        $row = (int) ($cart->id ?? 0) > 0 ? $this->store->find((int) $cart->id, $shopId) : null;
        if ($row === null || $row['result'] === null || !self::sameHolder($row, $cart)) {
            return;
        }
        $row['usedSource'] = $source === self::SOURCE_EARLIER ? self::SOURCE_EARLIER : self::SOURCE_ORDER;
        $row['usedAt']     = ($this->clock)();
        $row['orderId']    = null;
        $this->store->save($row);
    }

    /** Hook `actionValidateOrder`: enlaza carrito→pedido si la firma de ese carrito se usó. Nunca lanza. */
    public function linkOrderFromHook(array $params): void
    {
        $cart  = $params['cart'] ?? null;
        $order = $params['order'] ?? null;
        $cartId = is_object($cart) ? (int) ($cart->id ?? 0) : 0;
        $orderId = is_object($order) ? (int) ($order->id ?? 0) : 0;
        if ($cartId <= 0 || $orderId <= 0) {
            return;
        }
        $row = $this->store->find($cartId, (int) ($order->id_shop ?? 0));
        if ($row === null || $row['usedSource'] === null || !self::sameHolder($row, $cart)) {
            return;
        }
        $row['orderId'] = $orderId;
        $this->store->save($row);
    }

    /**
     * Titular: id_guest (cookie del visitante, sobrevive al paso a cliente) o id_customer (cuenta), los dos del
     * carrito. Basta que coincida uno MAYOR que cero: el id_cart solo no vale, porque quien conozca el de otro
     * carrito no hereda su firma sin ser también ese guest/cliente.
     *
     * @param array<string,mixed> $row
     */
    private static function sameHolder(array $row, object $cart): bool
    {
        $guest    = (int) ($cart->id_guest ?? 0);
        $customer = (int) ($cart->id_customer ?? 0);

        return ($guest > 0 && $guest === (int) $row['guest']) || ($customer > 0 && $customer === (int) $row['customer']);
    }

    /** @return array<string,mixed> Fila vigente del carrito, o nueva; si cambió el titular, sin firma. */
    private function rowFor(object $cart, int $shopId, int $now): array
    {
        $cartId = (int) $cart->id;
        $row    = $this->store->find($cartId, $shopId);
        $fresh  = [
            'cart' => $cartId, 'shop' => $shopId, 'guest' => 0, 'customer' => 0, 'result' => null,
            'verifiedAt' => null, 'expiresAt' => null, 'attempts' => 0, 'windowStart' => $now,
            'usedSource' => null, 'usedAt' => null, 'orderId' => null,
        ];
        if ($row !== null && $row['result'] !== null && !self::sameHolder($row, $cart)) {
            $row['result'] = $row['verifiedAt'] = $row['expiresAt'] = null;
        }
        $row ??= $fresh;
        $row['guest']    = (int) ($cart->id_guest ?? 0);
        $row['customer'] = (int) ($cart->id_customer ?? 0);

        return $row;
    }
}
