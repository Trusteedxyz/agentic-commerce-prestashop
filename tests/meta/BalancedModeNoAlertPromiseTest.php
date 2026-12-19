<?php

declare(strict_types=1);

namespace Trusteed\Tests\Meta;

use PHPUnit\Framework\TestCase;

/**
 * Balanced (fail mode) only writes ONE line to the PrestaShop log, rate-limited
 * (SnapshotClient). No text may promise the merchant is warned/alerted.
 * Tests intent per language, not literal wording.
 */
final class BalancedModeNoAlertPromiseTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    /** @return array<string, array{string, string}> file => [text, regex] */
    public static function files(): array
    {
        $en = '/(balanced|raises? an alert|alerts? you)[^|\n]{0,80}(raises? an alert|alerts? you|notif|warns? you)/i';
        $read = static fn (string $f): string => (string) file_get_contents(self::ROOT . '/' . $f);
        // Sección más reciente del changelog (la primera `## [`), sea [Unreleased] o una versión.
        preg_match('/\n## \[.*?(?=\n## \[|\z)/s', $read('CHANGELOG.md'), $latest);
        $unreleased = $latest[0] ?? '';
        // Sin sección que leer, el test pasaría sin comprobar nada.
        self::assertNotSame('', $unreleased, 'CHANGELOG.md sin ninguna sección `## [`');

        return [
            'README.md' => [$read('README.md'), $en],
            'AdminSettings.php' => [$read('src/Enforcement/AdminSettings.php'), $en],
            'CHANGELOG (latest section)' => [(string) $unreleased, $en],
            'README.es.md' => [$read('README.es.md'), '/(balanced|equilibrado)[^|\n]{0,80}(avis|alert|notific)/iu'],
            'translations/es.php' => [$read('translations/es.php'), '/Equilibrado[^\']{0,60}(avis|alert|notific)/iu'],
            'README.fr.md' => [$read('README.fr.md'), '/balanced[^|\n]{0,80}(alerte|avert|notifi)/iu'],
            'README.de.md' => [$read('README.de.md'), '/balanced[^|\n]{0,80}(alarm|warn|benachrichtig)/iu'],
        ];
    }

    /** @dataProvider files */
    public function testNoTextPromisesTheMerchantIsAlerted(string $text, string $regex): void
    {
        self::assertGreaterThan(100, strlen($text));
        self::assertSame(0, preg_match($regex, $text, $m), 'Promises an alert: ' . ($m[0] ?? ''));
    }

    public function testReadmesAndPanelSayTheTruth(): void
    {
        $must = [
            'README.md' => '/only a line is written to the store\'s log/i',
            'README.es.md' => '/solo se escribe una línea en el registro \(log\) de la tienda/iu',
            'src/Enforcement/AdminSettings.php' => '/only a line is written to the store\\\\\'s log/i',
            'translations/es.php' => '/solo se escribe una línea en el registro \(log\) de la tienda/iu',
        ];
        foreach ($must as $file => $re) {
            self::assertSame(1, preg_match($re, (string) file_get_contents(self::ROOT . '/' . $file)), $file);
        }
        self::assertSame(1, preg_match('/Fixed[\s\S]*no longer say the merchant is alerted/', (string) file_get_contents(self::ROOT . '/CHANGELOG.md')));
    }
}
