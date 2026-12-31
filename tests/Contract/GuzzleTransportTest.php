<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use Closure;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exception\ApiException;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Exception\TransportException;
use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Session;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Upload;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

/**
 * Exercises the default Guzzle handler and real HTTP framing on an isolated ephemeral numeric loopback port.
 */
final class GuzzleTransportTest extends TestCase
{
    /**
     * Checks signed and unsigned requests without trusting environment proxies.
     * The loopback peer independently verifies the HMAC of a binary multipart
     * file spanning multiple stream reads and the exact idempotency key.
     */
    public function testDirectTransferAndUpload(): void
    {
        $this->withServer(function (string $origin): void {
            $session = new Session(new Configuration(
                $origin,
                new Credentials('7|synthetic-loopback-token', 'synthetic-loopback-hmac-secret'),
                allowLocalHttp: true,
            ));
            $saved = getenv('http_proxy');
            putenv('http_proxy=http://127.0.0.1:1');
            ob_start();
            try {
                $public = $session->request(Operation::SystemCheck, self::decode(...));
                $private = $session->request(Operation::SystemAuthenticate, self::decode(...), options: new Options(locale: 'identity-encoded'));
            } finally {
                putenv($saved === false ? 'http_proxy' : 'http_proxy='.$saved);
                $output = ob_get_clean();
            }
            self::assertSame('', $output);
            self::assertSame('Local Transport', $public->data->site_name);
            self::assertSame('ok', $private->data->status);
            $contents = str_repeat("\0binary\r\nfixture\xFF", 8_192);
            $upload = $session->request(
                Operation::PaymentsAttachReceipt,
                self::decode(...),
                path: ['order' => 1],
                key: 'fixture-receipt-key',
                upload: new Upload('fixture.bin', $contents),
            );
            self::assertSame('fixture.bin', $upload->data->filename);
            self::assertSame('application/octet-stream', $upload->data->content_type);
            self::assertSame(strlen($contents), $upload->data->size_bytes);
            self::assertSame(hash('sha256', $contents), $upload->data->sha256);
        });
    }

    /**
     * Checks redirects and a delayed server on the production transport path.
     */
    public function testRedirectAndTimeout(): void
    {
        $this->withServer(function (string $origin): void {
            $session = new Session(new Configuration($origin, allowLocalHttp: true, timeoutSeconds: 0.5));
            try {
                $session->request(Operation::SystemCheck, self::decode(...), options: new Options(locale: 'fr'));
                self::fail('The transport followed a redirect.');
            } catch (ProtocolException $error) {
                self::assertSame(302, $error->meta?->httpStatus);
            }

            $this->expectException(TransportException::class);
            $session->request(Operation::SystemCheck, self::decode(...), options: new Options(locale: 'de'));
        });
    }

    /**
     * The router delays completion beyond the timeout. An immediate protocol
     * error demonstrates that the excessive response was stopped during transfer.
     */
    #[TestWith(['oversized-length'])]
    #[TestWith(['oversized-chunked'])]
    #[TestWith(['oversized-header-count'])]
    #[TestWith(['oversized-header-bytes'])]
    #[TestWith(['oversized-header-many'])]
    #[TestWith(['oversized-gzip-length'])]
    #[TestWith(['compressed-gzip-chunked'])]
    public function testEarlyAbort(string $scenario): void
    {
        $this->withServer(function (string $origin) use ($scenario): void {
            $session = new Session(new Configuration(
                $origin,
                new Credentials('7|synthetic-loopback-token', 'synthetic-loopback-hmac-secret'),
                allowLocalHttp: true,
                maxResponseBytes: 64,
                timeoutSeconds: 1,
            ));
            try {
                $session->request(Operation::SystemAuthenticate, self::decode(...), options: new Options(locale: $scenario));
                self::fail('The invalid response reached the decoder.');
            } catch (ProtocolException $error) {
                self::assertSame(200, $error->meta?->httpStatus);
                self::assertSame('req-'.$scenario, $error->meta->requestId);
                if (str_contains($scenario, 'header')) {
                    self::assertNull($error->meta->correlationId);
                    self::assertCount(1, $error->meta->headers);
                }
            }
        });
    }

    /**
     * The chunked body consists of a complete JSON envelope followed by valid
     * whitespace. Every individual chunk fits the budget. Guzzle must accept
     * the exact cumulative limit, then reject the first excess byte before
     * the delayed end marker or the request timeout.
     */
    public function testChunkedResponsesRespectTheCumulativeByteLimit(): void
    {
        $this->withServer(function (string $origin): void {
            $session = new Session(new Configuration(
                $origin,
                allowLocalHttp: true,
                maxResponseBytes: 65_536,
                timeoutSeconds: 1,
            ));
            $accepted = $session->request(
                Operation::SystemCheck,
                self::decode(...),
                options: new Options(locale: 'chunked-exact'),
            );
            self::assertSame(65_536, strlen($accepted->raw()));
            self::assertSame('ok', $accepted->data->status);

            try {
                $session->request(
                    Operation::SystemCheck,
                    self::decode(...),
                    options: new Options(locale: 'chunked-one-over'),
                );
                self::fail('The sink accepted more than the cumulative response budget.');
            } catch (ProtocolException $error) {
                self::assertSame('req-chunked-one-over', $error->meta?->requestId);
                self::assertStringContainsString('size limit', $error->getMessage());
                self::assertNull($error->getPrevious());
            }
        });
    }

    /**
     * A peer can close its connection after valid JSON but before it has sent
     * the full declared entity. The SDK must report an uncertain transfer,
     * withhold the signed request and allow a subsequent independent call.
     */
    public function testIncompleteTransferCannotBecomeASuccessfulEnvelope(): void
    {
        $this->withServer(function (string $origin): void {
            $session = new Session(new Configuration(
                $origin,
                new Credentials('7|synthetic-loopback-token', 'synthetic-loopback-hmac-secret'),
                allowLocalHttp: true,
                timeoutSeconds: 1,
            ));
            try {
                $session->request(
                    Operation::SystemAuthenticate,
                    self::decode(...),
                    options: new Options(locale: 'truncated-body'),
                );
                self::fail('Guzzle returned a successful result for a truncated transfer.');
            } catch (TransportException $error) {
                self::assertNull($error->getPrevious());
                self::assertStringNotContainsString('synthetic-loopback', (string) $error);
            }

            $next = $session->request(Operation::SystemAuthenticate, self::decode(...));
            self::assertSame('ok', $next->data->status);
        });
    }

    /**
     * Checks that Guzzle returns a rate-limit envelope to the SDK's error
     * decoder instead of throwing its own HTTP status exception. The caller
     * retains the server's explicit retry hint and future machine code.
     */
    public function testHttpRejectionReachesTheApiDecoder(): void
    {
        $this->withServer(function (string $origin): void {
            $session = new Session(new Configuration($origin, allowLocalHttp: true));
            try {
                $session->request(
                    Operation::SystemCheck,
                    self::decode(...),
                    options: new Options(locale: 'rate-limit'),
                );
                self::fail('A 429 reply was accepted as a successful result.');
            } catch (ApiException $error) {
                self::assertSame(429, $error->meta->httpStatus);
                self::assertSame('11', $error->meta->retryAfter);
                self::assertSame('fixture_limit', $error->errorCode);
                self::assertNull($error->details);
                self::assertSame(['code' => 'fixture_limit', 'details' => null], get_object_vars($error->error));
                self::assertSame('req-rate-limit', $error->meta->requestId);
            }
        });
    }

    /**
     * Verifies the next call has a new connection and independent response budget.
     */
    public function testRecoveryAfterHeaderAbort(): void
    {
        $this->withServer(function (string $origin): void {
            $session = new Session(new Configuration($origin, allowLocalHttp: true));
            try {
                $session->request(Operation::SystemCheck, self::decode(...), options: new Options(locale: 'oversized-header-quick'));
                self::fail('Expected header limit enforcement.');
            } catch (ProtocolException $error) {
                self::assertSame(200, $error->meta?->httpStatus);
            }

            self::assertSame('ok', $session->request(Operation::SystemCheck, self::decode(...))->data->status);
        });
    }

    /**
     * Reads the loopback fixture independently of the domain decoders.
     *
     * @param stdClass|list<mixed> $result
     */
    public static function decode(stdClass|array $result): stdClass
    {
        self::assertInstanceOf(stdClass::class, $result);

        return $result;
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

        // Flush even a one-byte excess immediately. PHP's default output buffer
        // would otherwise hide the final chunk until the fixture closes.
        $process = proc_open([PHP_BINARY, '-d', 'output_buffering=0', '-S', $address, $router], [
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
