<?php

declare(strict_types=1);

namespace Trusteed\Tests\AgentQuote;

use PHPUnit\Framework\TestCase;
use Trusteed\AgentQuote\QuoteEndpoint;
use Trusteed\AgentQuote\QuoteError;
use Trusteed\AgentQuote\QuotePort;
use Trusteed\Storage\FileCache;

final class QuoteEndpointTest extends TestCase
{
    private const SECRET = 'ps-quote-test-secret';
    private const NOW = 1700000000;
    private const BODY = '{"lines":[{"product_id":12,"variation_id":0,"qty":1}]}';
    // `Trusteed_Agent_Orders_Endpoint::quote_hash` (plugin Woo) sobre el mismo presupuesto.
    private const WOO_HASH = '8015c9320222fef636772d0d29e61139bcf05668efc7695eb63f7aad0fdd0062';

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/tq_ep_' . bin2hex(random_bytes(6));
    }

    /** @param array<string,mixed>|\Throwable|null $result */
    private function port(array|\Throwable|null $result = null): QuotePort
    {
        return new class ($result ?? self::quote()) implements QuotePort {
            /** @var list<array<string,mixed>> */
            public array $calls = [];

            public function __construct(private array|\Throwable $result)
            {
            }

            public function quote(array $input): array
            {
                $this->calls[] = $input;
                if ($this->result instanceof \Throwable) {
                    throw $this->result;
                }
                return $this->result;
            }
        };
    }

    /** @return array<string,mixed> */
    private static function quote(): array
    {
        return [
            'total_cents' => 1331,
            'currency' => 'EUR',
            'shipping' => ['rates' => [['label' => 'Envío «Exprés» / 24h', 'id' => '3', 'cost_cents' => 200]], 'chosen' => null],
            'subtotal_cents' => 1000,
            'shipping_cents' => 200,
            'discount_cents' => 100,
            'lines' => [['variation_id' => 0, 'product_id' => 12, 'qty' => 1, 'line_total_cents' => 1000]],
        ];
    }

    private static function sign(string $body): string
    {
        return 't=' . self::NOW . ',v1=' . hash_hmac('sha256', self::NOW . '.' . $body, self::SECRET);
    }

    /** @return array{0:int,1:array<string,mixed>} */
    private function call(
        QuotePort $port,
        string $body = self::BODY,
        ?string $header = null,
        bool $enabled = true,
        string $method = 'POST',
        ?callable $log = null
    ): array {
        $endpoint = new QuoteEndpoint($port, new FileCache($this->dir), $log);

        return $endpoint->handle($enabled, $method, $header ?? self::sign($body), $body, self::SECRET, self::NOW);
    }

    private function replayEntries(): int
    {
        return count(glob($this->dir . '/*') ?: []);
    }

    private static function code(array $response): array
    {
        return [$response[0], $response[1]['error']['code'] ?? null];
    }

    public function testDisabledAnswers404BeforeLookingAtAnything(): void
    {
        $port = $this->port();

        self::assertSame([404, 'quote_disabled'], self::code($this->call($port, enabled: false)));
        self::assertSame([404, 'quote_disabled'], self::code($this->call($port, header: 'garbage', enabled: false, method: 'GET')));
        self::assertSame([], $port->calls);
        self::assertSame(0, $this->replayEntries());
    }

    public function testOnlyPost(): void
    {
        self::assertSame([405, 'method_not_allowed'], self::code($this->call($this->port(), method: 'GET')));
    }

    public function testOversizedBodyIsRejected(): void
    {
        $port = $this->port();

        self::assertSame([413, 'payload_too_large'], self::code($this->call($port, str_repeat(' ', 65537))));
        self::assertSame([], $port->calls);
    }

    public function testBadSignatureIs401WithoutTouchingPortOrReplayCache(): void
    {
        $port = $this->port();
        $response = $this->call($port, header: 't=' . self::NOW . ',v1=' . str_repeat('a', 64));

        self::assertSame([401, ['error' => ['code' => 'trusteed_unauthorized', 'message' => 'Unauthorized']]], $response);
        self::assertSame([], $port->calls);
        self::assertSame(0, $this->replayEntries());
    }

    public function testReplayedRequestIs401(): void
    {
        $port = $this->port();

        self::assertSame(200, $this->call($port)[0]);
        self::assertSame([401, 'trusteed_unauthorized'], self::code($this->call($port)));
        self::assertCount(1, $port->calls);
    }

    public function testInvalidBodyIs400(): void
    {
        foreach (['not json', '"x"', '{"lines":[]}'] as $body) {
            self::assertSame([400, 'invalid_request'], self::code($this->call($this->port(), $body)), $body);
        }
    }

    public function testSuccessDerivesTaxAndHashesLikeWoo(): void
    {
        $port = $this->port();
        [$status, $body] = $this->call($port);

        self::assertSame(200, $status);
        self::assertSame(231, $body['tax_cents']);
        self::assertSame(
            $body['total_cents'],
            $body['subtotal_cents'] + $body['shipping_cents'] + $body['tax_cents'] - $body['discount_cents']
        );
        self::assertSame(self::WOO_HASH, $body['quote_hash']);
        self::assertSame(12, $port->calls[0]['lines'][0]['product_id']);
    }

    public function testNegativeTaxIsNeverPublished(): void
    {
        $response = $this->call($this->port(['total_cents' => 1099] + self::quote()));

        self::assertSame([500, 'internal_error'], self::code($response));
    }

    public function testPortErrorsKeepTheNestedShape(): void
    {
        $response = $this->call($this->port(new QuoteError(409, 'out_of_stock', 'Out of stock.')));

        self::assertSame([409, ['error' => ['code' => 'out_of_stock', 'message' => 'Out of stock.']]], $response);
    }

    public function testUnexpectedExceptionsDoNotLeakTheirMessage(): void
    {
        $logged = [];
        $response = $this->call(
            $this->port(new \RuntimeException('SELECT secret FROM ps_x')),
            log: static function (string $m) use (&$logged): void {
                $logged[] = $m;
            }
        );

        self::assertSame([500, 'internal_error'], self::code($response));
        self::assertStringNotContainsString('secret', (string) json_encode($response));
        self::assertCount(1, $logged);
        self::assertStringContainsString('RuntimeException', $logged[0]);
        self::assertStringNotContainsString('secret', $logged[0]);
    }
}
