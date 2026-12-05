<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Api\Exception\ApiException;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Exception\TransportException;
use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Client;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Exercises the ping contract at the PSR-18 boundary using synthetic credentials.
 */
final class PlatformPingTest extends TestCase
{
    private const string ORIGIN = 'https://exchanger.example';

    private const string TOKEN = '7|synthetic-ping-test-token';

    private const string HMAC_SECRET = 'synthetic-ping-test-hmac-secret';

    private const string TIMESTAMP = '2026-12-05T14:52:10+04:00';

    /**
     * Checks the unsigned path, requested locale, and decoded ping payload.
     */
    public function testPublicPingUsesThePublicPathWithoutCredentials(): void
    {
        $history = [];
        $client = $this->client([$this->success()], $history);

        $response = $client->platform()->ping();

        self::assertSame('ok', $response->result->status);
        self::assertSame('Partner Sandbox', $response->result->siteName);
        self::assertSame(self::TIMESTAMP, $response->result->time);
        self::assertSame('Готово', $response->message);
        self::assertSame('req-ping-001', $response->metadata->requestId);
        self::assertSame('corr-ping-001', $response->metadata->correlationId);
        self::assertSame(self::TIMESTAMP, $response->metadata->timestamp);
        self::assertSame(200, $response->metadata->httpStatus);

        self::assertCount(1, $history);
        $request = $history[0];
        self::assertSame('GET', $request->getMethod());
        self::assertSame(self::ORIGIN.'/api/v3/ping', (string) $request->getUri());
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
        self::assertSame('ru', $request->getHeaderLine('X-Locale'));
        self::assertSame('', (string) $request->getBody());
        self::assertFalse($request->hasHeader('Authorization'));
        self::assertFalse($request->hasHeader('X-Api-Signature'));
        self::assertFalse($request->hasHeader('X-Api-Signature-Version'));
        self::assertFalse($request->hasHeader('X-Api-Timestamp'));
        self::assertFalse($request->hasHeader('X-Api-Nonce'));
    }

    /**
     * Checks the wire signature independently and requires a fresh nonce per call.
     */
    public function testPrivatePingSignsTheTransmittedRequestAndRefreshesTheNonce(): void
    {
        $history = [];
        $client = $this->client([$this->success(), $this->success()], $history);

        $client->platform()->privatePing(new RequestOptions(locale: 'en'));
        $client->platform()->privatePing();

        self::assertCount(2, $history);
        $first = $history[0];
        $second = $history[1];
        self::assertSame('en', $first->getHeaderLine('X-Locale'));
        self::assertSame('ru', $second->getHeaderLine('X-Locale'));

        foreach ([$first, $second] as $request) {
            self::assertSame('GET', $request->getMethod());
            self::assertSame(self::ORIGIN.'/api/v3/private/ping', (string) $request->getUri());
            self::assertSame('', (string) $request->getBody());
            self::assertSame('Bearer '.self::TOKEN, $request->getHeaderLine('Authorization'));
            self::assertSame('v2', $request->getHeaderLine('X-Api-Signature-Version'));

            $timestamp = $request->getHeaderLine('X-Api-Timestamp');
            $nonce = $request->getHeaderLine('X-Api-Nonce');
            self::assertMatchesRegularExpression('/^[0-9]+$/D', $timestamp);
            self::assertMatchesRegularExpression('/^[A-Za-z0-9._:-]{8,128}$/D', $nonce);

            $signedBytes = implode("\n", [
                'v2',
                'GET',
                '/api/v3/private/ping',
                '',
                hash('sha256', ''),
                $timestamp,
                $nonce,
                '',
            ]);
            $wireDigest = $request->getHeaderLine('X-Api-Signature');
            if (str_starts_with($wireDigest, 'sha256=')) {
                $wireDigest = substr($wireDigest, strlen('sha256='));
            }
            self::assertSame(hash_hmac('sha256', $signedBytes, self::HMAC_SECRET), $wireDigest);
        }

        self::assertNotSame($first->getHeaderLine('X-Api-Nonce'), $second->getHeaderLine('X-Api-Nonce'));
        self::assertNotSame($first->getHeaderLine('X-Api-Signature'), $second->getHeaderLine('X-Api-Signature'));
    }

    /**
     * Requires credentials for the private ping and keeps the public ping usable without them.
     */
    public function testPrivatePingRequiresCredentialsBeforeSendingAnyRequest(): void
    {
        $history = [];
        $client = $this->client([$this->success()], $history, authenticated: false);

        try {
            $client->platform()->privatePing();
            self::fail('The signed operation must require configured credentials.');
        } catch (LogicException) {
            self::assertSame([], $history);
        }

        self::assertSame('ok', $client->platform()->ping()->result->status);
        self::assertCount(1, $history);
    }

    /**
     * Verifies that a server error preserves its code, localized message, and trace.
     */
    public function testApiExceptionPreservesOpaqueErrorCodeAndMetadata(): void
    {
        $failure = [
            'state' => 1,
            'message' => 'Повторите позже',
            'code' => 429,
            'error' => [
                'code' => 'new_platform_limit',
                'type' => 'new_platform_limit',
                'details' => (object) ['scope' => 'integration'],
            ],
            'meta' => $this->trace(),
        ];
        $history = [];
        $client = $this->client([$this->http(429, $failure, ['Retry-After' => '12'])], $history);

        try {
            $client->platform()->privatePing();
            self::fail('An API failure must throw an ApiException.');
        } catch (ApiException $exception) {
            self::assertSame('new_platform_limit', $exception->errorCode);
            self::assertSame('The API rejected the request.', $exception->getMessage());
            self::assertSame('Повторите позже', $exception->localizedMessage());
            self::assertEquals((object) ['scope' => 'integration'], $exception->details);
            self::assertSame('req-ping-001', $exception->metadata->requestId);
            self::assertSame('corr-ping-001', $exception->metadata->correlationId);
            self::assertSame(429, $exception->metadata->httpStatus);
            self::assertSame('12', $exception->metadata->retryAfter);
        }
    }

    /**
     * Preserves empty object, empty list, and null as distinct API error details.
     */
    public function testApiExceptionPreservesTheShapeOfEmptyErrorDetails(): void
    {
        foreach ([(object) [], [], null] as $details) {
            $history = [];
            $failure = $this->http(401, [
                'state' => 1,
                'message' => 'Authentication failed',
                'code' => 401,
                'error' => ['code' => 'invalid_signature', 'type' => 'invalid_signature', 'details' => $details],
                'meta' => $this->trace(),
            ]);
            $client = $this->client([$failure], $history);

            try {
                $client->platform()->privatePing();
                self::fail('The invalid signature response must throw an ApiException.');
            } catch (ApiException $exception) {
                self::assertSame(get_debug_type($details), get_debug_type($exception->details));
                self::assertEquals($details, $exception->details);
            }
        }
    }

    /**
     * Checks that an HTML proxy error retains headers without exposing its body.
     */
    public function testNonJsonResponsePreservesHttpMetadata(): void
    {
        $history = [];
        $client = $this->client([
            new HttpResponse(502, [
                'Content-Type' => 'text/html',
                'X-Request-Id' => 'proxy-123',
                'Retry-After' => '5',
            ], '<html>private upstream error details</html>'),
        ], $history);

        try {
            $client->platform()->ping();
            self::fail('An invalid response must throw a ProtocolException.');
        } catch (ProtocolException $exception) {
            self::assertSame(502, $exception->metadata->httpStatus);
            self::assertSame('proxy-123', $exception->metadata->requestId);
            self::assertSame('5', $exception->metadata->retryAfter);
            self::assertStringNotContainsString('private upstream error details', $exception->getMessage());
        }
    }

    /**
     * Rejects a response over the configured body limit and preserves HTTP metadata.
     */
    public function testOversizedResponseRetainsTraceHeadersWithoutDecodingTheBody(): void
    {
        $history = [];
        $client = $this->client([
            $this->http(200, [
                'state' => 0,
                'message' => str_repeat('a', 1024 * 1024),
                'result' => ['status' => 'ok', 'site_name' => 'Partner Sandbox', 'time' => self::TIMESTAMP],
                'meta' => $this->trace(),
            ], [
                'X-Request-Id' => 'http-request-id',
                'X-Correlation-Id' => 'http-correlation-id',
            ]),
        ], $history, maxResponseBytes: 1_000_000);

        try {
            $client->platform()->ping();
            self::fail('A response exceeding the ping body limit must be rejected.');
        } catch (ProtocolException $exception) {
            self::assertSame(200, $exception->metadata->httpStatus);
            self::assertSame('http-request-id', $exception->metadata->requestId);
            self::assertSame('http-correlation-id', $exception->metadata->correlationId);
            self::assertNull($exception->metadata->timestamp);
        }
    }

    /**
     * Rejects a success envelope whose result does not match the ping schema.
     */
    public function testInvalidPingShapeIsAProtocolException(): void
    {
        $history = [];
        $client = $this->client([
            $this->http(200, [
                'state' => 0,
                'message' => 'OK',
                'result' => ['status' => 'ok', 'site_name' => [], 'time' => self::TIMESTAMP],
                'meta' => $this->trace(),
            ]),
        ], $history);

        $this->expectException(ProtocolException::class);

        $client->platform()->ping();
    }

    /**
     * Verifies that the reference PSR-18 transport returns a redirect without forwarding credentials.
     */
    public function testSignedRequestDoesNotFollowAnExternalRedirect(): void
    {
        $history = [];
        $client = $this->client([
            new HttpResponse(302, ['Location' => 'https://redirect.example/api/v3/private/ping']),
            $this->success(),
        ], $history);

        try {
            $client->platform()->privatePing();
            self::fail('A redirect from the configured origin must be rejected.');
        } catch (ProtocolException $exception) {
            self::assertSame(302, $exception->metadata->httpStatus);
        }

        self::assertCount(1, $history);
        self::assertSame(self::ORIGIN.'/api/v3/private/ping', (string) $history[0]->getUri());
    }

    /**
     * Verifies that a network failure cannot expose the exception's signed request.
     */
    public function testNetworkExceptionDoesNotExposeCredentials(): void
    {
        $history = [];
        $failure = static function (RequestInterface $request): never {
            throw new ConnectException('Sensitive transport detail: '.self::TOKEN, $request);
        };
        $client = $this->client([$failure], $history);

        try {
            $client->platform()->privatePing();
            self::fail('A connection failure must throw a TransportException.');
        } catch (TransportException $exception) {
            self::assertStringNotContainsString(self::TOKEN, $exception->getMessage());
            self::assertStringNotContainsString(self::HMAC_SECRET, $exception->getMessage());
            self::assertNotInstanceOf(ClientExceptionInterface::class, $exception->getPrevious());
        }
    }

    /**
     * Checks that the loopback exception cannot allow a remote plaintext origin.
     */
    public function testPlainHttpOnRemoteOriginIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Config(origin: 'http://exchanger.example', allowInsecureLoopback: true);
    }

    /**
     * Assembles a client around the same PSR-18 entry point used with real HTTP.
     *
     * @param list<ResponseInterface|Throwable|callable(RequestInterface): never> $queue
     * @param list<RequestInterface> $history
     * @param bool $authenticated
     * @param int $maxResponseBytes
     */
    private function client(
        array $queue,
        array &$history,
        bool $authenticated = true,
        int $maxResponseBytes = Config::DEFAULT_MAX_RESPONSE_BYTES,
    ): Client {
        $handler = HandlerStack::create(new MockHandler($queue));
        $handler->push(Middleware::mapRequest(static function (RequestInterface $request) use (&$history): RequestInterface {
            $history[] = $request;

            return $request;
        }));

        return new Client(
            new Config(
                origin: self::ORIGIN,
                credentials: $authenticated
                    ? new Credentials(bearerToken: self::TOKEN, hmacSecret: self::HMAC_SECRET)
                    : null,
                locale: 'ru',
                maxResponseBytes: $maxResponseBytes,
            ),
            new HttpClient(['handler' => $handler]),
            new HttpFactory(),
        );
    }

    /**
     * Builds a success envelope matching the shared public and private ping schema.
     */
    private function success(): HttpResponse
    {
        return $this->http(200, [
            'state' => 0,
            'message' => 'Готово',
            'result' => [
                'status' => 'ok',
                'site_name' => 'Partner Sandbox',
                'time' => self::TIMESTAMP,
            ],
            'meta' => $this->trace(),
        ]);
    }

    /**
     * Supplies matching body and header trace identifiers for the wire fixtures.
     *
     * @return array{request_id: string, correlation_id: string, timestamp: string}
     */
    private function trace(): array
    {
        return [
            'request_id' => 'req-ping-001',
            'correlation_id' => 'corr-ping-001',
            'timestamp' => self::TIMESTAMP,
        ];
    }

    /**
     * Encodes a fixture envelope as an actual HTTP response body.
     *
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     */
    private function http(int $status, array $payload, array $headers = []): HttpResponse
    {
        return new HttpResponse($status, $headers + [
            'Content-Type' => 'application/json',
            'X-Request-Id' => 'req-ping-001',
            'X-Correlation-Id' => 'corr-ping-001',
        ], json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
