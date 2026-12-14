<?php

declare(strict_types=1);

namespace Trusteed\Tests\AgentQuote;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trusteed\AgentQuote\QuoteInput;

final class QuoteInputTest extends TestCase
{
    private const LINE = ['product_id' => 12, 'variation_id' => 34, 'qty' => 1];

    /** @return iterable<string,array{array<string,mixed>}> */
    public static function invalid(): iterable
    {
        $line = self::LINE;
        yield 'no lines' => [[]];
        yield 'empty lines' => [['lines' => []]];
        yield 'lines not array' => [['lines' => 'x']];
        yield '101 lines' => [['lines' => array_fill(0, 101, $line)]];
        yield 'line not array' => [['lines' => [1]]];
        yield 'qty 0' => [['lines' => [['qty' => 0] + $line]]];
        yield 'qty 1000' => [['lines' => [['qty' => 1000] + $line]]];
        yield 'product_id string' => [['lines' => [['product_id' => '12'] + $line]]];
        yield 'product_id 0' => [['lines' => [['product_id' => 0] + $line]]];
        yield 'variation_id -1' => [['lines' => [['variation_id' => -1] + $line]]];
        yield 'coupon 65' => [['lines' => [$line], 'coupons' => [str_repeat('a', 65)]]];
        yield 'coupon empty' => [['lines' => [$line], 'coupons' => ['']]];
        yield 'coupon not string' => [['lines' => [$line], 'coupons' => [5]]];
        yield 'method injection' => [['lines' => [$line], 'shipping_method_id' => '3;DROP']];
        yield 'method newline' => [['lines' => [$line], 'shipping_method_id' => "3\n"]];
        yield 'method int' => [['lines' => [$line], 'shipping_method_id' => 3]];
        yield 'method 11 digits' => [['lines' => [$line], 'shipping_method_id' => str_repeat('1', 11)]];
    }

    /** @param array<string,mixed> $body */
    #[DataProvider('invalid')]
    public function testInvalidInputIsRejected(array $body): void
    {
        self::assertNull(QuoteInput::normalize($body));
    }

    public function testValidInputIsNormalised(): void
    {
        $out = QuoteInput::normalize([
            'lines' => [['product_id' => 12, 'qty' => 2, 'extra' => 'x']],
            'coupons' => ['SAVE10'],
            'shipping_method_id' => '3',
            'shipping_address' => ['country' => 'ES', 'city' => ' <b>Vigo</b> ', 'email' => 'a@b.c', 'state' => 7],
            'currency' => 'EUR',
            'request_id' => 'uuid',
        ]);

        self::assertSame([
            'lines' => [['product_id' => 12, 'variation_id' => 0, 'qty' => 2]],
            'coupons' => ['SAVE10'],
            'shipping_method_id' => '3',
            'shipping_address' => ['city' => 'Vigo', 'country' => 'ES'],
            'currency' => 'EUR',
        ], $out);
    }

    public function testOptionalFieldsDefaultToEmpty(): void
    {
        $out = QuoteInput::normalize(['lines' => [self::LINE], 'currency' => 'eur;', 'shipping_method_id' => null]);

        self::assertSame([], $out['coupons']);
        self::assertNull($out['shipping_method_id']);
        self::assertSame([], $out['shipping_address']);
        self::assertSame('', $out['currency']);
    }
}
