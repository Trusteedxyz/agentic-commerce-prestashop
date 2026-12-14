<?php

declare(strict_types=1);

namespace Trusteed\Tests\AgentQuote;

use PHPUnit\Framework\TestCase;
use Trusteed\AgentQuote\PsCartQuoter;

final class PsStateCodesTest extends TestCase
{
    public function testAlsoTriesThePrestashopPrefixedCode(): void
    {
        self::assertSame(['PO', 'ES-PO'], PsCartQuoter::stateCodes('PO', 'ES'));
        self::assertSame([], PsCartQuoter::stateCodes('', 'ES'));
    }

    /** `address()` necesita PrestaShop: se fija en el fuente que el país con DNI obligatorio no rechaza la cotización. */
    public function testFillsThePlaceholderDniWhenTheCountryRequiresIt(): void
    {
        $src = (string) file_get_contents(__DIR__ . '/../../src/AgentQuote/PsCartQuoter.php');
        self::assertStringContainsString('$address->dni = $country->need_identification_number ? \'00000000\' : \'\';', $src);
    }
}
