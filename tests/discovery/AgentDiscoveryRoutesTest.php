<?php

declare(strict_types=1);

namespace Trusteed\Tests\Discovery;

use PHPUnit\Framework\TestCase;
use Trusteed\Discovery\AgentDiscoveryRoutes;
use Trusteed\Storage\FileCache;

/** Rutas, `<link>` y banderas del descubrimiento en el dominio de la tienda. */
final class AgentDiscoveryRoutesTest extends TestCase
{
    /** @return array<string,string> regla => doc */
    private static function rules(bool $discovery, bool $ucp, string $slug): array
    {
        $out = [];
        foreach (AgentDiscoveryRoutes::routes($discovery, $ucp, $slug) as $route) {
            self::assertSame('agentdiscovery', $route['controller']);
            self::assertSame(['fc', 'module', 'doc'], array_keys($route['params']));
            self::assertSame('trusteed', $route['params']['module']);
            $out[$route['rule']] = $route['params']['doc'];
        }

        return $out;
    }

    public function testRoutesFollowTheFlagsAndNeedASlug(): void
    {
        self::assertSame([], self::rules(false, false, 'x'));
        self::assertSame([], self::rules(true, false, ''));
        self::assertSame([], self::rules(true, true, '../x'));
        self::assertSame(['.well-known/ucp' => 'ucp'], self::rules(false, true, 'x'));
        self::assertSame([
            '.well-known/ucp'                   => 'ucp',
            '.well-known/ucp-capabilities.json' => 'ucp-capabilities',
            '.well-known/agent-card.json'       => 'agent-card',
            'llms.txt'                          => 'llms',
        ], self::rules(true, false, 'x'));
    }

    public function testHeadLink(): void
    {
        $base = 'https://api.trusteed.xyz';
        self::assertSame(
            '<link rel="alternate" type="text/plain" title="llms.txt" href="https://shop.example/a&quot;b/llms.txt">',
            AgentDiscoveryRoutes::headLink(true, 'x', $base, 'https://shop.example/a"b/')
        );
        self::assertSame('', AgentDiscoveryRoutes::headLink(false, 'x', $base, 'https://shop.example/'));
        self::assertSame('', AgentDiscoveryRoutes::headLink(true, '', $base, 'https://shop.example/'));
        self::assertSame('', AgentDiscoveryRoutes::headLink(true, 'x', 'https://evil.example', 'https://shop.example/'));
    }

    /** @return array{0:int,1:array<string,string>,2:string} */
    private function respond(string $doc, bool $discovery, bool $ucp, string $method = 'GET', string $base = '', string $slug = 'xures', bool $webmcp = false): array
    {
        $dir  = sys_get_temp_dir() . '/trusteed-adr-' . bin2hex(random_bytes(4));
        $http = static fn (string $url): array => ['code' => 200, 'body' => '{"u":1}', 'error' => '', 'headers' => []];
        try {
            return AgentDiscoveryRoutes::respond($doc, $method, $discovery, $ucp, $base, $slug, 'Xurés', new FileCache($dir), $http, $webmcp);
        } finally {
            array_map('unlink', glob($dir . '/*') ?: []);
            @rmdir($dir);
        }
    }

    public function testTheOldFlagOnlyOpensUcp(): void
    {
        self::assertSame(200, $this->respond('ucp', false, true)[0]);
        foreach (['ucp-capabilities', 'agent-card', 'llms'] as $doc) {
            self::assertSame(404, $this->respond($doc, false, true)[0], $doc);
        }
        foreach (['ucp', 'ucp-capabilities', 'agent-card', 'llms'] as $doc) {
            self::assertSame(404, $this->respond($doc, false, false)[0], $doc);
            self::assertSame(200, $this->respond($doc, true, false)[0], $doc);
        }
        self::assertSame(404, $this->respond('../etc', true, true)[0]);
    }

    public function testLlmsTxtFollowsTheWebmcpSetting(): void
    {
        self::assertStringNotContainsString('WebMCP', $this->respond('llms', true, false)[2]);
        self::assertStringContainsString('## Browser agents (WebMCP)', $this->respond('llms', true, false, 'GET', '', 'xures', true)[2]);
    }

    public function testLlmsTxtResponse(): void
    {
        [$status, $headers, $body] = $this->respond('llms', true, false);
        self::assertSame(200, $status);
        self::assertSame('text/plain; charset=utf-8', $headers['Content-Type']);
        self::assertSame('noindex', $headers['X-Robots-Tag']);
        self::assertSame('nosniff', $headers['X-Content-Type-Options']);
        self::assertStringContainsString('- Discovery MCP endpoint: https://api.trusteed.xyz/xures/mcp/discovery', $body);
        self::assertSame(404, $this->respond('llms', true, false, 'GET', 'https://evil.example')[0]);
        self::assertSame(404, $this->respond('llms', true, false, 'GET', '', '')[0]);
        self::assertSame(405, $this->respond('llms', true, false, 'POST')[0]);
    }
}
