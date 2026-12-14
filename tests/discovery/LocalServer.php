<?php

declare(strict_types=1);

namespace Trusteed\Tests\Discovery;

/** `php -S` local con un router dado, para probar el cURL real. */
final class LocalServer
{
    /** @var resource */
    private $process;
    private string $router;
    public string $url;

    public function __construct(string $routerPhp)
    {
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        $port  = (int) substr((string) strrchr((string) stream_socket_get_name($probe, false), ':'), 1);
        fclose($probe);
        $this->router = sys_get_temp_dir() . '/trusteed-router-' . bin2hex(random_bytes(4)) . '.php';
        file_put_contents($this->router, $routerPhp);
        $null          = ['file', '/dev/null', 'w'];
        $this->process = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . $port, $this->router],
            [0 => ['file', '/dev/null', 'r'], 1 => $null, 2 => $null],
            $pipes
        );
        $this->url = 'http://127.0.0.1:' . $port;
        for ($i = 0; $i < 60; $i++) {
            $c = @fsockopen('127.0.0.1', $port, $e, $s, 0.2);
            if ($c !== false) {
                fclose($c);

                return;
            }
            usleep(100000);
        }
        throw new \RuntimeException('el servidor de prueba no arrancó');
    }

    public function stop(): void
    {
        proc_terminate($this->process);
        proc_close($this->process);
        @unlink($this->router);
    }
}
