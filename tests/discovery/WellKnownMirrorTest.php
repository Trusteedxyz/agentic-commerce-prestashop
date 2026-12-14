<?php

declare(strict_types=1);

namespace Trusteed\Tests\Discovery;

use PHPUnit\Framework\TestCase;
use Trusteed\Discovery\WellKnownMirror;
use Trusteed\Enforcement\BoundedHttpGet;
use Trusteed\Storage\FileCache;

require_once __DIR__ . '/LocalServer.php';

/** Espejo de los documentos de descubrimiento de la API en el dominio de la tienda. */
final class WellKnownMirrorTest extends TestCase
{
    private const BASE = 'https://api.trusteed.xyz';
    private const UCP  = '/.well-known/ucp';

    private string $dir = '';
    private int $calls = 0;

    protected function setUp(): void
    {
        $this->dir   = sys_get_temp_dir() . '/trusteed-wk-' . bin2hex(random_bytes(4));
        $this->calls = 0;
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        @rmdir($this->dir);
    }

    /** @param array<string,string> $headers */
    private function origin(int $code, string $body, array $headers = []): \Closure
    {
        return function (string $url) use ($code, $body, $headers): array {
            $this->calls++;

            return ['code' => $code, 'body' => $body, 'error' => '', 'headers' => $headers];
        };
    }

    /** @return array{0:int,1:array<string,string>,2:string} */
    private function get(\Closure $http, string $path = self::UCP, string $method = 'GET', string $base = self::BASE, string $slug = 'xures'): array
    {
        return WellKnownMirror::respond($method, $path, $base, $slug, new FileCache($this->dir), $http);
    }

    public function testSourceUrlsOfTheThreeDocuments(): void
    {
        self::assertSame(self::BASE . '/.well-known/ucp?store=xures', WellKnownMirror::sourceUrl(self::UCP, self::BASE, 'xures'));
        self::assertSame(
            self::BASE . '/.well-known/ucp-capabilities.json?store=xures',
            WellKnownMirror::sourceUrl('/.well-known/ucp-capabilities.json', self::BASE . '/', 'xures')
        );
        self::assertSame(
            self::BASE . '/xures/.well-known/agent-card.json',
            WellKnownMirror::sourceUrl('/.well-known/agent-card.json', self::BASE, 'xures')
        );
        self::assertSame(self::BASE . '/.well-known/ucp?store=xures', WellKnownMirror::sourceUrl(self::UCP, '', 'xures'));
        self::assertSame('', WellKnownMirror::sourceUrl('/.well-known/security.txt', self::BASE, 'xures'));
    }

    /** @return iterable<string,array{string}> */
    public static function badSlugs(): iterable
    {
        yield 'traversal' => ['../x'];
        yield 'vacío' => [''];
        yield '101' => [str_repeat('a', 101)];
        yield 'salto final' => ["xures\n"];
        yield 'query' => ['a&b=c'];
    }

    /** @dataProvider badSlugs */
    public function testAnInvalidSlugRequestsNothing(string $slug): void
    {
        self::assertSame('', WellKnownMirror::sourceUrl(self::UCP, self::BASE, $slug));
        self::assertSame(404, $this->get($this->origin(200, '{}'), self::UCP, 'GET', self::BASE, $slug)[0]);
        self::assertSame(0, $this->calls);
    }

    /** @return iterable<string,array{string}> */
    public static function badBases(): iterable
    {
        yield 'host ajeno' => ['https://evil.example'];
        yield 'http a producción' => ['http://api.trusteed.xyz'];
        yield 'http de desarrollo' => ['http://localhost:3000'];
        yield 'userinfo' => ['https://evil.example\\@api.trusteed.xyz'];
        yield 'query' => ['https://api.trusteed.xyz?x='];
        yield 'file' => ['file:///etc/passwd'];
    }

    /** @dataProvider badBases */
    public function testAnUntrustedApiBaseIsNeverRequested(string $base): void
    {
        self::assertSame('', WellKnownMirror::sourceUrl(self::UCP, $base, 'xures'));
        self::assertSame(404, $this->get($this->origin(200, '{}'), self::UCP, 'GET', $base)[0]);
        self::assertSame(0, $this->calls);
    }

    public function testABodyIsCopiedByteForByteWithItsSignatureHeaders(): void
    {
        $body = "{ \"a\" :  1,\n \"ñ\":\"/x\" }\n";
        [$status, $headers, $out] = $this->get($this->origin(200, $body, [
            'X-JWS-Signature' => "sig\r\nSet-Cookie: a=b",
            'X-Manifest-Hash' => 'h',
            'Set-Cookie'      => 'no',
        ]));

        self::assertSame(200, $status);
        self::assertSame($body, $out);
        self::assertSame('sigSet-Cookie: a=b', $headers['X-JWS-Signature']);
        self::assertSame('h', $headers['X-Manifest-Hash']);
        self::assertArrayNotHasKey('Set-Cookie', $headers);
        self::assertSame('application/json; charset=utf-8', $headers['Content-Type']);
        self::assertSame('*', $headers['Access-Control-Allow-Origin']);
        self::assertSame('X-JWS-Signature, X-JWS-Kid, X-JWS-Signed-At, X-Manifest-Hash', $headers['Access-Control-Expose-Headers']);
        self::assertSame('nosniff', $headers['X-Content-Type-Options']);
        self::assertSame('public, max-age=300', $headers['Cache-Control']);
        // La copia cacheada sale igual.
        self::assertSame($body, $this->get($this->origin(500, ''))[2]);
    }

    /** @return iterable<string,array{int,string,int,string}> */
    public static function originFailures(): iterable
    {
        yield 'HTML con 200' => [200, '<html>secreto</html>', 503, '{"error":"unavailable"}'];
        yield 'JSON escalar' => [200, '"secreto"', 503, '{"error":"unavailable"}'];
        yield '404' => [404, '{"store":"secreto"}', 404, '{"error":"not_found"}'];
        yield '500' => [500, '{"trace":"secreto"}', 503, '{"error":"unavailable"}'];
        yield 'redirección' => [302, '', 503, '{"error":"unavailable"}'];
    }

    /** @dataProvider originFailures */
    public function testOriginErrorsNeverReachTheVisitor(int $code, string $body, int $status, string $expected): void
    {
        [$got, $headers, $out] = $this->get($this->origin($code, $body, ['X-JWS-Kid' => 'k']));

        self::assertSame($status, $got);
        self::assertSame($expected, $out);
        self::assertSame('public, max-age=60', $headers['Cache-Control']);
        self::assertArrayNotHasKey('X-JWS-Kid', $headers);
    }

    /** Envejece las entradas de la caché: FileCache usa time() y no admite reloj. */
    private function age(int $seconds): void
    {
        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            $data['e'] -= $seconds;
            file_put_contents($file, json_encode($data));
        }
    }

    public function testSuccessIsCachedFiveMinutesAndErrorOneMinute(): void
    {
        $ok = $this->origin(200, '{}');
        $this->get($ok);
        $this->age(298);
        $this->get($ok);
        self::assertSame(1, $this->calls);

        $this->tearDown();
        $this->calls = 0;
        $down = $this->origin(500, '');
        $this->get($down);
        $this->get($down);
        self::assertSame(1, $this->calls);
        $this->age(61);
        $this->get($down);
        self::assertSame(2, $this->calls);
    }

    public function testOptionsAndOtherMethods(): void
    {
        [$status, $headers, $body] = $this->get($this->origin(200, '{}'), self::UCP, 'OPTIONS');
        self::assertSame([204, ''], [$status, $body]);
        self::assertSame('*', $headers['Access-Control-Allow-Origin']);
        self::assertSame('GET, OPTIONS', $headers['Access-Control-Allow-Methods']);
        self::assertSame(405, $this->get($this->origin(200, '{}'), self::UCP, 'POST')[0]);
        self::assertSame(0, $this->calls);
    }

    public function testRealCurlCapturesOnlyTheRequestedHeadersAndDoesNotFollowRedirects(): void
    {
        $server = new LocalServer(<<<'PHP'
<?php
if (isset($_GET['r'])) { header('Location: /', true, 302); exit; }
header('x-jws-signature: abc');
header('X-Other: no');
echo '{"a":1}';
PHP);
        try {
            $r = BoundedHttpGet::fetch($server->url . '/', [], 5, 1024, ['X-JWS-Signature', 'X-JWS-Kid']);
            self::assertSame(200, $r['code']);
            self::assertSame('{"a":1}', $r['body']);
            self::assertSame(['X-JWS-Signature' => 'abc'], $r['headers']);
            self::assertArrayNotHasKey('headers', BoundedHttpGet::fetch($server->url . '/', [], 5, 1024));
            self::assertSame(302, BoundedHttpGet::fetch($server->url . '/?r=1', [], 5, 1024)['code']);
        } finally {
            $server->stop();
        }
    }

    /** El origen por defecto (cURL real); `respond` no admite un host http. */
    public function testTheDefaultFetcherReturnsBytesAndSignature(): void
    {
        $server = new LocalServer(<<<'PHP'
<?php
header('X-JWS-Kid: k1');
echo '{"uri":"', $_SERVER['REQUEST_URI'], '"}';
PHP);
        try {
            $r = WellKnownMirror::fetch($server->url . '/.well-known/ucp?store=xures');
            self::assertSame(200, $r['code']);
            self::assertSame('{"uri":"/.well-known/ucp?store=xures"}', $r['body']);
            self::assertSame('k1', $r['headers']['X-JWS-Kid']);
        } finally {
            $server->stop();
        }
    }
}
