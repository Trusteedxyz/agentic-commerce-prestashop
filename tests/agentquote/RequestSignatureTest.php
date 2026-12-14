<?php

declare(strict_types=1);

namespace Trusteed\Tests\AgentQuote;

use PHPUnit\Framework\TestCase;
use Trusteed\AgentQuote\RequestSignature;
use Trusteed\Storage\FileCache;

final class RequestSignatureTest extends TestCase
{
    private const SECRET = 'ps-quote-test-secret';
    private const T = 1700000000;
    private const BODY = '{"lines":[{"product_id":12,"variation_id":34,"qty":1}],"coupons":[],"currency":"EUR","request_id":"11111111-2222-3333-4444-555555555555"}';
    // Calculados con node:crypto sobre "<t>.<cuerpo>", como `signWebhookPayload` de la API.
    private const V1 = '8887457319725e4ec169d5faa187d13e3081c8fcf5120196a08f36ba1d4d1af1';
    private const V1_EMPTY_KEY = '3276337790fbabe9c4786ec87d824fb432dcb8fc9fb9637c9d5ef1b54c567c7b';

    private static function header(string $v1 = self::V1): string
    {
        return 't=' . self::T . ',v1=' . $v1;
    }

    public function testAcceptsTheSignatureProducedByTheApi(): void
    {
        self::assertTrue(RequestSignature::verify(self::header(), self::BODY, self::SECRET, self::T));
        self::assertFalse(RequestSignature::verify(self::header(), self::BODY . ' ', self::SECRET, self::T));
        self::assertFalse(RequestSignature::verify(self::header(), self::BODY, 'other', self::T));
    }

    public function testClockWindowIsThreeHundredSecondsEachSide(): void
    {
        foreach ([-300, 300] as $delta) {
            self::assertTrue(RequestSignature::verify(self::header(), self::BODY, self::SECRET, self::T + $delta), "delta $delta");
        }
        foreach ([-301, 301] as $delta) {
            self::assertFalse(RequestSignature::verify(self::header(), self::BODY, self::SECRET, self::T + $delta), "delta $delta");
        }
    }

    public function testEmptySecretNeverVerifies(): void
    {
        self::assertFalse(RequestSignature::verify(self::header(self::V1_EMPTY_KEY), self::BODY, '', self::T));
    }

    public function testMalformedHeadersAreRejected(): void
    {
        foreach (['', 'v1=' . self::V1, 't=' . self::T, self::header(strtoupper(self::V1)), self::header(substr(self::V1, 0, 63)), 't=abc,v1=' . self::V1] as $header) {
            self::assertNull(RequestSignature::parse($header), $header);
            self::assertFalse(RequestSignature::verify($header, self::BODY, self::SECRET, self::T), $header);
        }
    }

    public function testASignatureCanOnlyBeUsedOnce(): void
    {
        $cache = new FileCache(sys_get_temp_dir() . '/tq_sig_' . bin2hex(random_bytes(6)));

        self::assertTrue(RequestSignature::registerUse(self::header(), $cache));
        self::assertFalse(RequestSignature::registerUse(self::header(), $cache));
        // Reescribir el mismo v1 con otro formato de cabecera tampoco cuela.
        self::assertFalse(RequestSignature::registerUse('v1=' . self::V1 . ', t=' . self::T, $cache));
    }
}
