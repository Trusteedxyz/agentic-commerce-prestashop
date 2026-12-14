<?php

declare(strict_types=1);

namespace Trusteed\Tests\Storefront;

use PHPUnit\Framework\TestCase;
use Trusteed\Storage\FileCache;
use Trusteed\Storefront\CatalogEndpoint;
use Trusteed\Storefront\RateLimit;

/** Bandera, método, límite y validación de `webmcpcatalog`. */
final class CatalogEndpointTest extends TestCase
{
    private string $dir = '';
    /** @var list<array<int,mixed>> */
    private array $reads = [];

    protected function setUp(): void
    {
        $this->dir   = sys_get_temp_dir() . '/trusteed-ce-' . bin2hex(random_bytes(4));
        $this->reads = [];
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        @rmdir($this->dir);
    }

    /**
     * @param array<mixed> $query
     * @return array{0:int,1:array<string,string>,2:array<string,mixed>}
     */
    private function handle(array $query, bool $on = true, string $method = 'GET', int $max = 60): array
    {
        return CatalogEndpoint::handle(
            $on,
            $method,
            '203.0.113.1',
            $query,
            new RateLimit(new FileCache($this->dir), $max),
            function (string $q, int $limit): array {
                $this->reads[] = [$q, $limit];

                return [['id' => 1, 'name' => 'a', 'quantity' => 5]];
            },
            function (int $id, int $ipa): ?array {
                $this->reads[] = [$id, $ipa];

                return $id === 404 ? null : ['id' => $id, 'name' => 'a', 'variants' => [], 'wholesale_price' => 1];
            },
            6000
        );
    }

    public function testOffIsNotFoundAndReadsAndWritesNothing(): void
    {
        self::assertSame(404, $this->handle(['action' => 'search', 'q' => 'a'], false)[0]);
        self::assertSame([], $this->reads);
        self::assertSame([], glob($this->dir . '/*') ?: []);
    }

    public function testOnlyGet(): void
    {
        foreach (['POST', 'PUT', 'DELETE'] as $method) {
            self::assertSame(405, $this->handle(['action' => 'search', 'q' => 'a'], true, $method)[0]);
        }
        self::assertSame([], $this->reads);
    }

    public function testSearchAndProductGoThroughTheWhitelist(): void
    {
        [$status, $headers, $body] = $this->handle(['action' => 'search', 'q' => "  taza  "]);
        self::assertSame(200, $status);
        self::assertSame(['products'], array_keys($body));
        self::assertArrayNotHasKey('quantity', $body['products'][0]);
        self::assertSame([['taza', 10]], $this->reads);
        self::assertSame('no-store', $headers['Cache-Control']);
        self::assertSame('nosniff', $headers['X-Content-Type-Options']);
        self::assertArrayNotHasKey('Access-Control-Allow-Origin', $headers);

        $this->reads = [];
        [$status, , $body] = $this->handle(['action' => 'product', 'id' => '7', 'ipa' => '9']);
        self::assertSame(200, $status);
        self::assertArrayNotHasKey('wholesale_price', $body['product']);
        self::assertSame([], $body['product']['variants']);
        self::assertSame([[7, 9]], $this->reads);
        self::assertSame(404, $this->handle(['action' => 'product', 'id' => '404'])[0]);
    }

    /** @return iterable<string,array{array<mixed>}> */
    public static function invalid(): iterable
    {
        yield 'sin acción' => [[]];
        yield 'acción array' => [['action' => ['search']]];
        yield 'sin q' => [['action' => 'search']];
        yield 'q vacía' => [['action' => 'search', 'q' => '   ']];
        yield 'q array' => [['action' => 'search', 'q' => ['a']]];
        yield 'q larga' => [['action' => 'search', 'q' => str_repeat('ñ', 101)]];
        yield 'q con control' => [['action' => 'search', 'q' => "a\x00b"]];
        yield 'q no UTF-8' => [['action' => 'search', 'q' => "\xff"]];
        yield 'limit 0' => [['action' => 'search', 'q' => 'a', 'limit' => '0']];
        yield 'limit 21' => [['action' => 'search', 'q' => 'a', 'limit' => '21']];
        yield 'limit texto' => [['action' => 'search', 'q' => 'a', 'limit' => '5x']];
        yield 'id ausente' => [['action' => 'product']];
        yield 'id 0' => [['action' => 'product', 'id' => '0']];
        yield 'id texto' => [['action' => 'product', 'id' => '1 OR 1']];
        yield 'ipa negativa' => [['action' => 'product', 'id' => '1', 'ipa' => '-1']];
    }

    /**
     * @param array<mixed> $query
     * @dataProvider invalid
     */
    public function testInvalidInputIsRejectedBeforeReading(array $query): void
    {
        [$status, , $body] = $this->handle($query);
        self::assertSame([400, ['error' => 'invalid_request']], [$status, $body]);
        self::assertSame([], $this->reads);
    }

    public function testBoundsAreAccepted(): void
    {
        self::assertSame(200, $this->handle(['action' => 'search', 'q' => str_repeat('ñ', 100), 'limit' => '20'])[0]);
        self::assertSame(200, $this->handle(['action' => 'search', 'q' => 'a', 'limit' => '1'])[0]);
    }

    public function testRateLimit(): void
    {
        $this->handle(['action' => 'search', 'q' => 'a'], true, 'GET', 1);
        [$status, $headers, $body] = $this->handle(['action' => 'search', 'q' => 'a'], true, 'GET', 1);
        self::assertSame([429, ['error' => 'rate_limited']], [$status, $body]);
        self::assertSame('60', $headers['Retry-After']);
        self::assertCount(1, $this->reads);
    }
}
