<?php

declare(strict_types=1);

namespace Trusteed\Tests\Enforcement;

use PHPUnit\Framework\TestCase;
use Trusteed\Enforcement\CapabilitiesReporter;
use Trusteed\Service\AgentSurfaceFlags;

require_once __DIR__ . '/../../src/Enforcement/CapabilitiesReporter.php';

/** Opción A: el reporte firmado lleva `networkToolsEnabled` y `sentAt`, y sale al guardar los ajustes. */
final class CapabilitiesReporterNetworkToolsTest extends TestCase
{
    private const SECRET = 'secret-for-tests';
    private const KEYS = [
        'TRUSTEED_CEL_MERCHANT_ID', 'TRUSTEED_CEL_INSTALLATION_ID', 'TRUSTEED_CEL_HMAC_SECRET', 'TRUSTEED_API_BASE',
        'TRUSTEED_WEBMCP_NETWORK_TOOLS', 'TRUSTEED_WEBMCP_BRIDGE_ENABLED',
    ];

    /** @var list<string> */
    private array $sent = [];

    protected function setUp(): void
    {
        $this->clean();
        \Configuration::updateValue('TRUSTEED_CEL_MERCHANT_ID', 'm1');
        \Configuration::updateValue('TRUSTEED_CEL_INSTALLATION_ID', 'i1');
        \Configuration::updateValue('TRUSTEED_CEL_HMAC_SECRET', self::SECRET);
        \Configuration::updateValue('TRUSTEED_API_BASE', 'https://api.trusteed.xyz');
        $this->sent = [];
        CapabilitiesReporter::setTransport(function (string $url, string $payload): array {
            $this->sent[] = $payload;

            return [202, '{}'];
        });
    }

    protected function tearDown(): void
    {
        CapabilitiesReporter::setTransport(null);
        $this->clean();
    }

    private function clean(): void
    {
        foreach (array_merge(self::KEYS, ['TRUSTEED_CEL_CAPS_REPORTED_AT', 'TRUSTEED_CEL_CAPS_ATTEMPT_AT']) as $k) {
            \Configuration::deleteByName($k);
        }
    }

    /** @return array<string,mixed> */
    private function lastBody(): array
    {
        self::assertNotEmpty($this->sent);

        return json_decode((string) end($this->sent), true);
    }

    /** @return iterable<string,array{0:mixed,1:mixed,2:bool}> */
    public static function flagCombos(): iterable
    {
        yield 'ambos 1' => ['1', '1', true];
        yield 'solo red' => ['1', '0', false];
        yield 'solo puente' => ['0', '1', false];
        yield 'ausentes' => [false, false, false];
        yield 'valores raros' => ['true', 'yes', false];
        yield 'espacio red' => ['1 ', '1', false];
        yield 'espacio puente' => ['1', ' 1', false];
    }

    /** @dataProvider flagCombos */
    public function testBodyCarriesStrictBoolean($net, $bridge, bool $expected): void
    {
        if ($net !== false) {
            \Configuration::updateValue('TRUSTEED_WEBMCP_NETWORK_TOOLS', $net);
        }
        if ($bridge !== false) {
            \Configuration::updateValue('TRUSTEED_WEBMCP_BRIDGE_ENABLED', $bridge);
        }
        self::assertTrue(CapabilitiesReporter::report('2.3.21'));
        self::assertSame($expected, $this->lastBody()['networkToolsEnabled']);
    }

    public function testBodyHasExactlyTheExpectedKeys(): void
    {
        CapabilitiesReporter::report('2.3.21');
        $k = array_keys($this->lastBody());
        sort($k);
        self::assertSame(['installationId', 'merchantId', 'networkToolsEnabled', 'platform', 'pluginVersion', 'sentAt', 'signalsProvided', 'signature'], $k);
    }

    public function testAFailedSaveReportIsRetriedWithinAnHourEvenIfReportedRecently(): void
    {
        \Configuration::updateValue('TRUSTEED_CEL_CAPS_REPORTED_VERSION', '2.3.21');
        \Configuration::updateValue('TRUSTEED_CEL_CAPS_REPORTED_AT', (string) time());
        CapabilitiesReporter::setTransport(static fn (): array => [500, '{}']);
        CapabilitiesReporter::reportNow('2.3.21');
        self::assertSame('0', (string) \Configuration::get('TRUSTEED_CEL_CAPS_REPORTED_AT'));
        $attempt = (int) \Configuration::get('TRUSTEED_CEL_CAPS_ATTEMPT_AT');
        self::assertTrue(CapabilitiesReporter::isDue('2.3.21', '2.3.21', 0, $attempt, $attempt + 3600));
        self::assertFalse(CapabilitiesReporter::isDue('2.3.21', '2.3.21', 0, $attempt, $attempt + 3599));
    }

    public function testASuccessfulSaveReportWaitsTwentyFourHours(): void
    {
        CapabilitiesReporter::reportNow('2.3.21');
        $at = (int) \Configuration::get('TRUSTEED_CEL_CAPS_REPORTED_AT');
        self::assertGreaterThan(0, $at);
        self::assertFalse(CapabilitiesReporter::isDue('2.3.21', '2.3.21', $at, $at, $at + 86399));
    }

    public function testBodyCarriesSentAtIso8601WithZone(): void
    {
        CapabilitiesReporter::report('2.3.21');
        $sentAt = $this->lastBody()['sentAt'];
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $sentAt);
        self::assertLessThan(10, abs(strtotime($sentAt) - time()));
    }

    public function testSignatureCoversBothNewFields(): void
    {
        \Configuration::updateValue('TRUSTEED_WEBMCP_NETWORK_TOOLS', '1');
        \Configuration::updateValue('TRUSTEED_WEBMCP_BRIDGE_ENABLED', '1');
        CapabilitiesReporter::report('2.3.21');
        $body = $this->lastBody();
        $signature = $body['signature'];
        unset($body['signature']);
        self::assertSame($signature, CapabilitiesReporter::hmacSign($body, self::SECRET));

        foreach (['networkToolsEnabled' => false, 'sentAt' => '2026-01-01T00:00:00Z'] as $field => $value) {
            $tampered = $body;
            $tampered[$field] = $value;
            self::assertNotSame($signature, CapabilitiesReporter::hmacSign($tampered, self::SECRET), $field);
        }
    }

    /** @dataProvider savers */
    public function testSavingTheSettingSendsAReportNow(string $method): void
    {
        AgentSurfaceFlags::{$method}('1', '2.3.21');
        self::assertCount(1, $this->sent);
        self::assertSame('2.3.21', (string) \Configuration::get('TRUSTEED_CEL_CAPS_REPORTED_VERSION'));
    }

    /** @return iterable<string,array{0:string}> */
    public static function savers(): iterable
    {
        yield 'puente' => ['saveBridge'];
        yield 'herramientas de red' => ['saveNetworkTools'];
    }

    /** @dataProvider savers */
    public function testAFailingReporterDoesNotBreakTheSave(string $method): void
    {
        CapabilitiesReporter::setTransport(static function (): array {
            throw new \RuntimeException('boom');
        });
        AgentSurfaceFlags::{$method}('1', '2.3.21');
        $key = $method === 'saveBridge' ? 'TRUSTEED_WEBMCP_BRIDGE_ENABLED' : 'TRUSTEED_WEBMCP_NETWORK_TOOLS';
        self::assertSame('1', \Configuration::get($key));
    }

    public function testSavingWithoutVersionSendsNothing(): void
    {
        AgentSurfaceFlags::saveBridge('1');
        self::assertSame([], $this->sent);
    }

    public function testTheAdminWiresTheVersionIntoBothSaves(): void
    {
        $src = (string) file_get_contents(__DIR__ . '/../../trusteed.php');
        self::assertMatchesRegularExpression('/saveBridge\(Tools::getValue\([^)]*\), \(string\) \$this->version\)/', $src);
        self::assertMatchesRegularExpression('/saveNetworkTools\(Tools::getValue\([^)]*\), \(string\) \$this->version\)/', $src);
    }
}
