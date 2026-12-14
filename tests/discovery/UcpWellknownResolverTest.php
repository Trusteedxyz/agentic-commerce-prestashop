<?php

declare(strict_types=1);

/**
 * ADR-077 — gate y URL central del relevo `/.well-known/ucp` (PrestaShop).
 *
 * La API busca la tienda por SLUG; el relevo usaba el id de comerciante y habría
 * respondido 404 (hallazgo 2 del diseño H+I, 2026-12-13). La copia del cuerpo la
 * prueba {@see \Trusteed\Tests\Discovery\WellKnownMirrorTest}.
 */

namespace Trusteed\Tests\Discovery;

use PHPUnit\Framework\TestCase;
use Trusteed\Discovery\UcpWellknownResolver;

final class UcpWellknownResolverTest extends TestCase
{
    /** @var array<string,mixed> */
    private array $previous = [];

    protected function setUp(): void
    {
        $this->previous       = \TestPsState::$config;
        \TestPsState::$config = [];
    }

    protected function tearDown(): void
    {
        \TestPsState::$config = $this->previous;
    }

    public function testDisabledByDefault(): void
    {
        self::assertFalse(UcpWellknownResolver::isEnabled());
    }

    public function testOnlyOneAndTrueEnable(): void
    {
        foreach (['1' => true, 'true' => true, '0' => false, 'yes' => false] as $value => $expected) {
            \TestPsState::$config['TRUSTEED_UCP_WELLKNOWN_ENABLED'] = (string) $value;
            self::assertSame($expected, UcpWellknownResolver::isEnabled(), (string) $value);
        }
    }

    public function testTargetUrlUsesTheStoreSlugNotTheMerchantId(): void
    {
        \TestPsState::$config['TRUSTEED_CEL_MERCHANT_ID'] = 'cm_123';
        self::assertSame('', UcpWellknownResolver::targetUrl(), 'sin slug no hay URL');

        \TestPsState::$config['TRUSTEED_STORE_SLUG'] = 'acme-store';
        self::assertSame('https://api.trusteed.xyz/.well-known/ucp?store=acme-store', UcpWellknownResolver::targetUrl());
    }
}
