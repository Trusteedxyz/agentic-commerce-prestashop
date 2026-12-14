<?php

declare(strict_types=1);

namespace Trusteed\Tests\Storefront;

use PHPUnit\Framework\TestCase;
use Trusteed\Storage\FileCache;
use Trusteed\Storefront\RateLimit;

/** 60 peticiones por minuto y por IP. */
final class RateLimitTest extends TestCase
{
    private string $dir = '';

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/trusteed-rl-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        @rmdir($this->dir);
    }

    public function testSixtyFirstRequestOfAMinuteIsRefusedPerIp(): void
    {
        $limit = new RateLimit(new FileCache($this->dir));
        for ($i = 1; $i <= 60; $i++) {
            self::assertTrue($limit->allow('203.0.113.1', 6000), "petición $i");
        }
        self::assertFalse($limit->allow('203.0.113.1', 6059));
        self::assertTrue($limit->allow('203.0.113.2', 6059), 'otra IP');
        self::assertTrue($limit->allow('203.0.113.1', 6060), 'minuto siguiente');
        self::assertCount(2, glob($this->dir . '/*') ?: [], 'un fichero por IP, no uno por minuto');
    }
}
