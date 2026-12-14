<?php

declare(strict_types=1);

namespace Trusteed\AgentQuote;

use Trusteed\Storage\FileCache;

/** Decisión de `POST quote`, sin `header()` ni `exit`: eso lo hace el controlador. */
final class QuoteEndpoint
{
    public const MAX_BODY_BYTES = 65536;

    /** @var callable(string):void|null */
    private $log;

    public function __construct(
        private QuotePort $port,
        private FileCache $replayCache,
        ?callable $log = null
    ) {
        $this->log = $log;
    }

    /** @return array{0:int,1:array<string,mixed>} */
    public function handle(bool $enabled, string $method, string $header, string $rawBody, string $secret, int $now): array
    {
        if (!$enabled) {
            return self::error(404, 'quote_disabled', 'Quote endpoint is disabled.');
        }
        if ($method !== 'POST') {
            return self::error(405, 'method_not_allowed', 'Method not allowed.');
        }
        if (strlen($rawBody) > self::MAX_BODY_BYTES) {
            return self::error(413, 'payload_too_large', 'Payload too large.');
        }
        if (!RequestSignature::verify($header, $rawBody, $secret, $now)
            || !RequestSignature::registerUse($header, $this->replayCache)) {
            return self::error(401, 'trusteed_unauthorized', 'Unauthorized');
        }
        $body = json_decode($rawBody, true);
        $input = is_array($body) ? QuoteInput::normalize($body) : null;
        if ($input === null) {
            return self::error(400, 'invalid_request', 'Invalid quote request.');
        }

        try {
            $quote = $this->port->quote($input);
            // Por construcción cuadra subtotal + envío + impuestos − descuento == total (lo exige la API).
            $quote['tax_cents'] = $quote['total_cents'] - $quote['subtotal_cents']
                - $quote['shipping_cents'] + $quote['discount_cents'];
            if ($quote['tax_cents'] < 0) {
                throw new \UnexpectedValueException('inconsistent totals');
            }
            $quote['quote_hash'] = self::quoteHash($quote);
        } catch (QuoteError $e) {
            return self::error($e->status, $e->errorCode, $e->getMessage());
        } catch (\Throwable $e) {
            // Sólo la clase: el mensaje puede llevar SQL o datos del comprador.
            if ($this->log !== null) {
                ($this->log)('[trusteed] quote failed: ' . get_class($e));
            }

            return self::error(500, 'internal_error', 'Internal error.');
        }

        return [200, $quote];
    }

    /** Puerto literal de `quote_hash` del plugin Woo: mismo presupuesto, mismo hash. */
    private static function quoteHash(array $quote): string
    {
        unset($quote['quote_hash']);

        return hash('sha256', (string) json_encode(self::canonical($quote), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private static function canonical(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (array_keys($value) !== range(0, count($value) - 1)) {
            ksort($value);
        }

        return array_map([self::class, 'canonical'], $value);
    }

    /** @return array{0:int,1:array{error:array{code:string,message:string}}} */
    private static function error(int $status, string $code, string $message): array
    {
        return [$status, ['error' => ['code' => $code, 'message' => $message]]];
    }
}
