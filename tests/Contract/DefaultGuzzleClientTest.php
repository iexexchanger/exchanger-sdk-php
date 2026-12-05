<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use Closure;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Exception\TransportException;
use IEXExchanger\Sdk\Client;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Exercises the built-in Guzzle client against a real local HTTP server.
 */
final class DefaultGuzzleClientTest extends TestCase
{
    /**
     * Verifies signed and public wire requests, redirect handling, and the total timeout.
     */
    public function testDefaultTransportUsesSafeRequestOptions(): void
    {
        $this->withServer(function (string $origin): void {
            $config = new Config(
                origin: $origin,
                credentials: new Credentials('7|synthetic-loopback-token', 'synthetic-loopback-hmac-secret'),
                locale: 'en',
                allowInsecureLoopback: true,
            );
            $client = new Client($config);

            self::assertSame('Local Transport', $client->platform()->ping()->result->siteName);
            self::assertSame('ok', $client->platform()->privatePing()->result->status);

            $redirectClient = new Client(new Config($origin, locale: 'fr', allowInsecureLoopback: true));
            try {
                $redirectClient->platform()->ping();
                self::fail('The default transport must return a redirect without following it.');
            } catch (ProtocolException $exception) {
                self::assertSame(302, $exception->metadata->httpStatus);
            }

            $timeoutClient = new Client(new Config($origin, locale: 'de', allowInsecureLoopback: true, timeoutSeconds: 1));
            $this->expectException(TransportException::class);
            $timeoutClient->platform()->ping();
        });
    }

    /**
     * Rejects a known oversized body as soon as its headers arrive.
     */
    public function testOversizedContentLengthStopsBeforeTheBody(): void
    {
        $this->withServer(function (string $origin): void {
            $client = new Client(new Config(
                origin: $origin,
                locale: 'oversized-length',
                allowInsecureLoopback: true,
                maxResponseBytes: 64,
                timeoutSeconds: 1,
            ));

            try {
                $client->platform()->ping();
                self::fail('The oversized response must be rejected before its delayed body.');
            } catch (ProtocolException $exception) {
                self::assertSame(200, $exception->metadata->httpStatus);
                self::assertSame('req-oversized-length', $exception->metadata->requestId);
                self::assertSame('The API response body exceeds the client size limit.', $exception->getMessage());
            }
        });
    }

    /**
     * Rejects a signed, chunked response after the limit is crossed on the wire.
     */
    public function testOversizedChunkedSignedResponseStopsDuringDownload(): void
    {
        $this->withServer(function (string $origin): void {
            $client = new Client(new Config(
                origin: $origin,
                credentials: new Credentials('7|synthetic-loopback-token', 'synthetic-loopback-hmac-secret'),
                locale: 'oversized-chunked',
                allowInsecureLoopback: true,
                maxResponseBytes: 64,
                timeoutSeconds: 1,
            ));

            try {
                $client->platform()->privatePing();
                self::fail('The chunked response must stop before its delayed final chunk.');
            } catch (ProtocolException $exception) {
                self::assertSame(200, $exception->metadata->httpStatus);
                self::assertSame('req-oversized-chunked', $exception->metadata->requestId);
                self::assertSame('The API response body exceeds the client size limit.', $exception->getMessage());
            }
        });
    }

    /**
     * Starts the deterministic loopback server and closes it after the assertions.
     *
     * @param Closure(string): void $callback
     * @return void
     */
    private function withServer(Closure $callback): void
    {
        $listener = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
        if ($listener === false) {
            throw new RuntimeException("A loopback port could not be reserved: $errorMessage ($errorCode).");
        }
        $address = stream_socket_get_name($listener, false);
        fclose($listener);
        if (!is_string($address)) {
            throw new RuntimeException('The reserved loopback port could not be identified.');
        }

        $router = __DIR__.'/../Fixtures/Http/ping-router.php';
        $log = tempnam(sys_get_temp_dir(), 'iex-sdk-http-');
        if ($log === false) {
            throw new RuntimeException('The loopback server log could not be created.');
        }

        $process = proc_open([PHP_BINARY, '-S', $address, $router], [
            0 => ['pipe', 'r'],
            1 => ['file', $log, 'a'],
            2 => ['file', $log, 'a'],
        ], $pipes, dirname($router));
        if (!is_resource($process)) {
            unlink($log);
            throw new RuntimeException('The loopback HTTP server could not be started.');
        }

        try {
            foreach ($pipes as $pipe) {
                fclose($pipe);
            }
            $this->waitForServer($address, $process);
            $callback('http://'.$address);
        } finally {
            proc_terminate($process);
            proc_close($process);
            unlink($log);
        }
    }

    /**
     * Waits for the child process to bind its port before sending test requests.
     *
     * @param string $address
     * @param resource $process
     * @return void
     */
    private function waitForServer(string $address, $process): void
    {
        for ($attempt = 0; $attempt < 100; $attempt++) {
            // A connection refusal is expected while the child process starts.
            set_error_handler(static fn (int $severity, string $message): bool => true);
            try {
                $socket = stream_socket_client('tcp://'.$address, $errorCode, $errorMessage, 0.05);
            } finally {
                restore_error_handler();
            }
            if (is_resource($socket)) {
                fclose($socket);

                return;
            }
            if (!proc_get_status($process)['running']) {
                break;
            }
            usleep(20_000);
        }

        throw new RuntimeException('The loopback HTTP server did not become ready.');
    }
}
