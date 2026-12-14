<?php

declare(strict_types=1);

namespace Trusteed\AgentQuote;

use Trusteed\Storage\FileCache;

/**
 * Firma de las llamadas de Trusteed: `X-Trusteed-Signature: t=<unix>,v1=<hex>`,
 * v1 = HMAC-SHA256(secreto, "<t>.<cuerpo crudo>"). Puerto de
 * `Trusteed_Agent_Request_Auth` (plugin Woo); sólo responde sí/no.
 */
final class RequestSignature
{
    private const TOLERANCE_SECONDS = 300;
    private const REPLAY_TTL_SECONDS = 600;

    public static function verify(string $header, string $rawBody, string $secret, int $now): bool
    {
        if ($secret === '') {
            return false;
        }
        $parsed = self::parse($header);
        if ($parsed === null || abs($now - $parsed['t']) > self::TOLERANCE_SECONDS) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $parsed['t'] . '.' . $rawBody, $secret), $parsed['v1']);
    }

    /** Sólo con una firma YA verificada: si no, cualquiera llenaría la caché. false = repetida. */
    public static function registerUse(string $header, FileCache $cache): bool
    {
        $parsed = self::parse($header);

        return $parsed !== null && $cache->addIfAbsent('sig_' . $parsed['v1'], 1, self::REPLAY_TTL_SECONDS);
    }

    /** @return array{t:int, v1:string}|null */
    public static function parse(string $header): ?array
    {
        $t = null;
        $v1 = null;
        foreach (explode(',', $header) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) !== 2) {
                continue;
            }
            if ($kv[0] === 't' && ctype_digit($kv[1])) {
                $t = (int) $kv[1];
            } elseif ($kv[0] === 'v1' && preg_match('/^[0-9a-f]{64}\z/', $kv[1]) === 1) {
                $v1 = $kv[1];
            }
        }

        return $t === null || $v1 === null ? null : ['t' => $t, 'v1' => $v1];
    }
}
