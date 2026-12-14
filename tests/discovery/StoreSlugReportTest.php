<?php

declare(strict_types=1);

namespace Trusteed\Tests\Discovery;

use PHPUnit\Framework\TestCase;
use Trusteed\Enforcement\CapabilitiesReporter;

require_once __DIR__ . '/LocalServer.php';

/** El slug de la tienda llega en el 202 del reporte de capacidades. */
final class StoreSlugReportTest extends TestCase
{
    /** @var array<string,mixed> */
    private array $previous = [];

    protected function setUp(): void
    {
        $this->previous = \TestPsState::$config;
    }

    protected function tearDown(): void
    {
        \TestPsState::$config = $this->previous;
    }

    private function reportAgainst(int $status, string $body): void
    {
        $server = new LocalServer('<?php http_response_code(' . $status . '); echo ' . var_export($body, true) . ';');
        try {
            \TestPsState::$config = array_merge(\TestPsState::$config, [
                'TRUSTEED_CEL_MERCHANT_ID'     => 'm1',
                'TRUSTEED_CEL_INSTALLATION_ID' => 'i1',
                'TRUSTEED_CEL_HMAC_SECRET'     => 's',
                'TRUSTEED_API_BASE'            => $server->url,
            ]);
            self::assertSame($status === 202, CapabilitiesReporter::report('2.3.18'));
        } finally {
            $server->stop();
        }
    }

    public function testAcceptedReportStoresTheSlug(): void
    {
        unset(\TestPsState::$config['TRUSTEED_STORE_SLUG']);
        $this->reportAgainst(202, '{"accepted":true,"storeSlug":"xures"}');
        self::assertSame('xures', \TestPsState::$config['TRUSTEED_STORE_SLUG'] ?? null);
    }

    /** @return iterable<string,array{int,string}> */
    public static function ignored(): iterable
    {
        yield 'script' => [202, '{"storeSlug":"<script>"}'];
        yield 'no es cadena' => [202, '{"storeSlug":["a"]}'];
        yield 'salto final' => [202, '{"storeSlug":"abc\n"}'];
        yield 'sin campo' => [202, '{"accepted":true}'];
        yield 'no JSON' => [202, 'xures'];
        yield 'rechazado' => [401, '{"storeSlug":"otro"}'];
    }

    /** @dataProvider ignored */
    public function testAnythingElseKeepsThePreviousSlug(int $status, string $body): void
    {
        \TestPsState::$config['TRUSTEED_STORE_SLUG'] = 'previo';
        $this->reportAgainst($status, $body);
        self::assertSame('previo', \TestPsState::$config['TRUSTEED_STORE_SLUG']);
    }
}
