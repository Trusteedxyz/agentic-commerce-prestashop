<?php

declare(strict_types=1);

namespace Trusteed\Enforcement;

/**
 * Almacén DEL SERVIDOR de la firma de navegador ya verificada (una fila por carrito y tienda).
 * Fila: cart, shop, guest, customer, result (?array), verifiedAt, expiresAt (?int, epoch), attempts, windowStart,
 * usedSource (?string), usedAt (?int), orderId (?int): rastro de que la firma se usó para un pedido.
 */
interface BrowserSignatureStore
{
    /** @return array<string,mixed>|null */
    public function find(int $cartId, int $shopId): ?array;

    /** @param array<string,mixed> $row */
    public function save(array $row): void;

    /**
     * Borra las filas sin firma vigente, con la ventana de verificaciones ya pasada y que no se usaron en un
     * pedido durante los últimos `$usedRetentionSeconds` (las usadas se conservan como rastro).
     */
    public function purge(int $now, int $windowSeconds, int $usedRetentionSeconds): void;
}
