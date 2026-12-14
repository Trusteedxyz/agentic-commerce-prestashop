<?php

declare(strict_types=1);

namespace Trusteed\AgentQuote;

/** Valida y normaliza el cuerpo de `quote`. null = inválido. */
final class QuoteInput
{
    private const ADDRESS_KEYS = [
        'first_name', 'last_name', 'company', 'address_1', 'address_2',
        'city', 'state', 'postcode', 'country', 'phone',
    ];

    /**
     * @param array<mixed> $body
     * @return array{lines:list<array{product_id:int,variation_id:int,qty:int}>,coupons:list<string>,shipping_method_id:?string,shipping_address:array<string,string>,currency:string}|null
     */
    public static function normalize(array $body): ?array
    {
        $lines = $body['lines'] ?? null;
        if (!is_array($lines) || $lines === [] || count($lines) > 100) {
            return null;
        }
        $outLines = [];
        foreach ($lines as $line) {
            if (!is_array($line)) {
                return null;
            }
            $pid = $line['product_id'] ?? null;
            $vid = $line['variation_id'] ?? 0;
            $qty = $line['qty'] ?? null;
            if (!is_int($pid) || $pid <= 0 || !is_int($vid) || $vid < 0 || !is_int($qty) || $qty < 1 || $qty > 999) {
                return null;
            }
            $outLines[] = ['product_id' => $pid, 'variation_id' => $vid, 'qty' => $qty];
        }

        $coupons = [];
        foreach ((array) ($body['coupons'] ?? []) as $code) {
            if (!is_string($code) || strlen($code) > 64 || self::clean($code) === '') {
                return null;
            }
            $coupons[] = self::clean($code);
        }

        $method = $body['shipping_method_id'] ?? null;
        if ($method !== null && (!is_string($method) || preg_match('/^\d{1,10}\z/', $method) !== 1)) {
            return null;
        }

        $currency = $body['currency'] ?? null;

        return [
            'lines' => $outLines,
            'coupons' => $coupons,
            'shipping_method_id' => $method,
            'shipping_address' => self::address($body['shipping_address'] ?? []),
            'currency' => is_string($currency) && preg_match('/^[A-Z]{3}\z/', $currency) === 1 ? $currency : '',
        ];
    }

    /** @return array<string,string> */
    private static function address(mixed $address): array
    {
        $out = [];
        if (!is_array($address)) {
            return $out;
        }
        foreach (self::ADDRESS_KEYS as $key) {
            if (isset($address[$key]) && is_string($address[$key])) {
                $out[$key] = self::clean($address[$key]);
            }
        }

        return $out;
    }

    private static function clean(string $value): string
    {
        return trim(strip_tags($value));
    }
}
