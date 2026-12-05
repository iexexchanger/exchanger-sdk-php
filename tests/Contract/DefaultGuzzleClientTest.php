<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use Closure;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\HttpFactory;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Exception\TransportException;
use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Client;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Api\Upload;
use IEXExchanger\Sdk\Internal\Http\BoundedGuzzleTransport;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\ResponseDecoder;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionProperty;
use ReflectionFunction;
use RuntimeException;

/**
 * Exercises the built-in Guzzle client against a real local HTTP server.
 */
final class DefaultGuzzleClientTest extends TestCase
{
    /**
     * Sends a streamed multipart body through the real cURL handler.
     */
    public function testDefaultTransportStreamsMultipartUpload(): void
    {
        $this->withServer(function (string $origin): void {
            $config = new Config(
                origin: $origin,
                credentials: new Credentials('7|synthetic-loopback-token', 'synthetic-loopback-hmac-secret'),
                allowInsecureLoopback: true,
            );
            $executor = new Executor($config, new BoundedGuzzleTransport($config), new HttpFactory());
            $contents = "\0binary\r\nfixture\xFF";
            $response = $executor->request(
                'POST',
                '/private/test-upload',
                true,
                null,
                ResponseDecoder::object(...),
                upload: new Upload('fixture.bin', $contents, 'application/octet-stream'),
            );

            self::assertSame('fixture.bin', $response->result->filename);
            self::assertSame('application/octet-stream', $response->result->content_type);
            self::assertSame(strlen($contents), $response->result->size_bytes);
            self::assertSame(hash('sha256', $contents), $response->result->sha256);
        });
    }

    /**
     * Keeps the default handler on cURL instead of Guzzle's stream fallback.
     */
    public function testDefaultTransportSelectsCurlHandler(): void
    {
        $transport = new BoundedGuzzleTransport(new Config('https://example.test'));
        $clientProperty = new ReflectionProperty(BoundedGuzzleTransport::class, 'client');
        $client = $clientProperty->getValue($transport);

        self::assertInstanceOf(GuzzleClient::class, $client);
        $handler = $client->getConfig('handler');
        self::assertInstanceOf(HandlerStack::class, $handler);
        $curlHandlerProperty = new ReflectionProperty(HandlerStack::class, 'handler');
        $guardedHandler = $curlHandlerProperty->getValue($handler);
        self::assertInstanceOf(Closure::class, $guardedHandler);
        $captured = (new ReflectionFunction($guardedHandler))->getStaticVariables();
        self::assertInstanceOf(CurlHandler::class, $captured['curlHandler'] ?? null);
    }

    /**
     * Fails before dispatch when the cURL transfer function is unavailable.
     */
    public function testDefaultTransportRejectsUnavailableCurlExecution(): void
    {
        $script = <<<'PHP'
require $argv[1];
try {
    new \IEXExchanger\Sdk\Client(new \IEXExchanger\Sdk\Config('https://example.test'));
} catch (\RuntimeException $exception) {
    fwrite(STDOUT, $exception->getMessage());
    exit(0);
}
exit(1);
PHP;
        $process = proc_open([
            PHP_BINARY,
            '-d',
            'disable_functions=curl_exec',
            '-r',
            $script,
            dirname(__DIR__, 2).'/vendor/autoload.php',
        ], [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('The cURL availability test process could not start.');
        }

        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $errorOutput = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        self::assertSame(0, proc_close($process), (string) $errorOutput);
        self::assertStringContainsString('requires PHP ext-curl', (string) $output);
    }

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
     * Keeps cURL's required debug callback from emitting signed headers.
     */
    public function testSignedRequestDoesNotEmitCurlDebugOutput(): void
    {
        $this->withServer(function (string $origin): void {
            $script = <<<'PHP'
require $argv[1];
$client = new \IEXExchanger\Sdk\Client(new \IEXExchanger\Sdk\Config(
    origin: $argv[2],
    credentials: new \IEXExchanger\Sdk\Credentials('7|synthetic-loopback-token', 'synthetic-loopback-hmac-secret'),
    allowInsecureLoopback: true,
));
$client->platform()->privatePing();
fwrite(STDOUT, 'ok');
PHP;
            $process = proc_open([
                PHP_BINARY,
                '-r',
                $script,
                dirname(__DIR__, 2).'/vendor/autoload.php',
                $origin,
            ], [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ], $pipes);
            if (!is_resource($process)) {
                throw new RuntimeException('The signed transport test process could not start.');
            }

            fclose($pipes[0]);
            $output = stream_get_contents($pipes[1]);
            $errorOutput = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);

            self::assertSame(0, proc_close($process));
            self::assertSame('ok', $output);
            self::assertSame(0, strlen((string) $errorOutput), 'The default transport emitted cURL debug output.');
        });
    }

    /**
     * Keeps an explicitly enabled HTTP loopback request off environment proxies.
     */
    public function testLoopbackOriginIgnoresHttpProxyEnvironment(): void
    {
        $previousProxy = getenv('HTTP_PROXY');
        $previousNoProxy = getenv('NO_PROXY');

        try {
            putenv('HTTP_PROXY=http://127.0.0.1:1');
            putenv('NO_PROXY=');

            $this->withServer(function (string $origin): void {
                $client = new Client(new Config($origin, allowInsecureLoopback: true));
                self::assertSame('Local Transport', $client->platform()->ping()->result->siteName);

                $uppercaseScheme = 'HTTP://'.substr($origin, 7);
                $client = new Client(new Config($uppercaseScheme, allowInsecureLoopback: true));
                self::assertSame('Local Transport', $client->platform()->ping()->result->siteName);
            });
        } finally {
            $previousProxy === false ? putenv('HTTP_PROXY') : putenv('HTTP_PROXY='.$previousProxy);
            $previousNoProxy === false ? putenv('NO_PROXY') : putenv('NO_PROXY='.$previousNoProxy);
        }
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
     * Accepts an explicitly identity-encoded response through the default client.
     */
    public function testIdentityEncodedResponsePasses(): void
    {
        $this->withServer(function (string $origin): void {
            $client = new Client(new Config(
                origin: $origin,
                locale: 'identity-encoded',
                allowInsecureLoopback: true,
            ));

            self::assertSame('Local Transport', $client->platform()->ping()->result->siteName);
        });
    }

    /**
     * Reuses the same transport after an early header callback interrupts cURL.
     */
    public function testHeaderAbortDoesNotPoisonTheNextRequest(): void
    {
        $this->withServer(function (string $origin): void {
            $client = new Client(new Config(
                origin: $origin,
                locale: 'en',
                allowInsecureLoopback: true,
            ));

            try {
                $client->platform()->ping(new RequestOptions(locale: 'oversized-header-quick'));
                self::fail('The oversized response headers must be rejected.');
            } catch (ProtocolException $exception) {
                self::assertSame('The API response headers exceed the client size limit.', $exception->getMessage());
            }

            self::assertSame('Local Transport', $client->platform()->ping()->result->siteName);
        });
    }

    /**
     * Refuses a chunked gzip entity at its headers before its delayed body.
     */
    public function testCompressedChunkedResponseStopsBeforeBodyDownload(): void
    {
        $this->withServer(function (string $origin): void {
            $client = new Client(new Config(
                origin: $origin,
                locale: 'compressed-gzip-chunked',
                allowInsecureLoopback: true,
                maxResponseBytes: 64,
                timeoutSeconds: 1,
            ));

            try {
                $client->platform()->ping();
                self::fail('The compressed response must be rejected before its delayed body.');
            } catch (ProtocolException $exception) {
                self::assertSame(200, $exception->metadata->httpStatus);
                self::assertSame('req-compressed-gzip-chunked', $exception->metadata->requestId);
                self::assertSame('The API response uses an unsupported content encoding.', $exception->getMessage());
            }
        });
    }

    /**
     * Rejects a compressed entity whose declared wire length exceeds the cap.
     */
    public function testCompressedContentLengthStopsBeforeBodyDownload(): void
    {
        $this->withServer(function (string $origin): void {
            $client = new Client(new Config(
                origin: $origin,
                locale: 'oversized-gzip-length',
                allowInsecureLoopback: true,
                maxResponseBytes: 64,
                timeoutSeconds: 1,
            ));

            try {
                $client->platform()->ping();
                self::fail('The compressed response must be rejected before its delayed body.');
            } catch (ProtocolException $exception) {
                self::assertSame(200, $exception->metadata->httpStatus);
                self::assertSame('req-oversized-gzip-length', $exception->metadata->requestId);
                self::assertSame('The API response body exceeds the client size limit.', $exception->getMessage());
            }
        });
    }

    /**
     * Rejects excessive parsed headers before downloading the delayed body.
     *
     * @param string $locale
     */
    #[TestWith(['oversized-header-count'])]
    #[TestWith(['oversized-header-bytes'])]
    #[TestWith(['oversized-header-many'])]
    public function testOversizedResponseHeadersStopBeforeBodyDownload(string $locale): void
    {
        $this->withServer(function (string $origin) use ($locale): void {
            $client = new Client(new Config(
                origin: $origin,
                locale: 'en',
                allowInsecureLoopback: true,
                maxResponseBytes: 64,
                timeoutSeconds: 1,
            ));

            try {
                $client->platform()->ping(new RequestOptions(locale: $locale));
                self::fail('The oversized response headers must be rejected before the delayed body.');
            } catch (ProtocolException $exception) {
                self::assertSame(200, $exception->metadata->httpStatus);
                self::assertSame('req-'.$locale, $exception->metadata->requestId);
                self::assertNull($exception->metadata->correlationId);
                self::assertCount(1, $exception->metadata->headers);
                self::assertSame('The API response headers exceed the client size limit.', $exception->getMessage());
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
