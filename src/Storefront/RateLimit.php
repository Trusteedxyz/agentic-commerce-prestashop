<?php

declare(strict_types=1);

namespace Trusteed\Storefront;

use Trusteed\Storage\FileCache;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Ventana fija de un minuto por IP. Un fichero por IP, que se reescribe.
 *
 * shortcut: get+set no es atómico, detrás de un proxy que reescriba REMOTE_ADDR
 * todos comparten cupo y los ficheros de IP que no vuelven quedan hasta que se
 * vacíe la caché de PS. Basta para una lectura; usar un contador compartido si no.
 */
final class RateLimit
{
    public function __construct(
        private readonly FileCache $cache,
        private readonly int $max = 60,
    ) {
    }

    public function allow(string $ip, int $now): bool
    {
        $minute = intdiv($now, 60);
        $seen   = $this->cache->get($ip);
        $count  = is_array($seen) && ($seen['m'] ?? null) === $minute ? (int) $seen['n'] : 0;
        if ($count >= $this->max) {
            return false;
        }
        $this->cache->set($ip, ['m' => $minute, 'n' => $count + 1], 60);

        return true;
    }
}
