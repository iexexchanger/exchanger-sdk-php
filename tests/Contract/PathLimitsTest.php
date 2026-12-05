<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Client;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\PathSegment;
use IEXExchanger\Sdk\Internal\Http\ResponseDecoder;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Checks that opaque path identifiers are bounded before URL escaping and request assembly.
 */
final class PathLimitsTest extends TestCase
{
    /**
     * Accepts both byte boundaries while preserving the existing RFC 3986 wire encoding.
     */
    public function testPathSegmentBoundariesAndWireEncoding(): void
    {
        $inputBoundary = str_repeat('a', PathSegment::MAX_INPUT_BYTES);
        $encodedBoundary = str_repeat(' ', 2_730).'aa';
        $opaqueIdentifier = "a/b%?\0é~";

        self::assertSame($inputBoundary, PathSegment::encode($inputBoundary));
        self::assertSame(PathSegment::MAX_ENCODED_BYTES, strlen(PathSegment::encode($encodedBoundary)));
        self::assertSame(rawurlencode($opaqueIdentifier), PathSegment::encode($opaqueIdentifier));

        foreach ([
            str_repeat('a', PathSegment::MAX_INPUT_BYTES + 1),
            $encodedBoundary.'a',
        ] as $oversizedIdentifier) {
            try {
                PathSegment::encode($oversizedIdentifier);
                self::fail('An oversized path identifier must be rejected before escaping.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('path identifier', $exception->getMessage());
            }
        }
    }

    /**
     * Rejects every major opaque-identifier service family before the transport runs.
     */
    public function testServicesRejectOversizedPathIdentifiersBeforeDispatch(): void
    {
        $transport = new class () implements ClientInterface {
            public int $calls = 0;

            /**
             * Counts any request that incorrectly reaches the network boundary.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->calls++;

                return new HttpResponse(200, [], '{}');
            }
        };
        $client = new Client(
            new Config('https://example.test', new Credentials('1|synthetic-token', 'synthetic-secret')),
            $transport,
            new HttpFactory(),
        );
        $oversizedIdentifier = str_repeat(' ', 2_731);

        foreach ([
            static fn () => $client->platform()->publicContract($oversizedIdentifier),
            static fn () => $client->platform()->publicSchema($oversizedIdentifier),
            static fn () => $client->orders()->get($oversizedIdentifier),
            static fn () => $client->verification()->identity($oversizedIdentifier),
            static fn () => $client->verification()->uploadIntent($oversizedIdentifier),
            static fn () => $client->webhooks()->get($oversizedIdentifier),
            static fn () => $client->webhooks()->getEvent($oversizedIdentifier),
            static fn () => $client->webhooks()->getDelivery($oversizedIdentifier),
        ] as $send) {
            try {
                $send();
                self::fail('The oversized identifier must be rejected before dispatch.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('path identifier', $exception->getMessage());
            }
        }

        self::assertSame(0, $transport->calls);
    }

    /**
     * Rejects navigation segments before a transport can normalize the signed URI path.
     */
    public function testNavigationSegmentsAreRejectedBeforeDispatch(): void
    {
        $transport = new class () implements ClientInterface {
            public int $calls = 0;

            /**
             * Counts any request that incorrectly passes path validation.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->calls++;

                return new HttpResponse(200, [], '{}');
            }
        };
        $config = new Config('https://example.test', new Credentials('1|synthetic-token', 'synthetic-secret'));
        $client = new Client($config, $transport, new HttpFactory());
        $executor = new Executor($config, $transport, new HttpFactory());

        self::assertSame('a..b', PathSegment::encode('a..b'));
        self::assertSame('%252e%252e', PathSegment::encode('%2e%2e'));

        foreach (['.', '..'] as $segment) {
            foreach ([
                static fn () => PathSegment::encode($segment),
                static fn () => $client->platform()->publicContract($segment),
                static fn () => $client->orders()->get($segment),
                static fn () => $client->verification()->identity($segment),
                static fn () => $client->webhooks()->get($segment),
            ] as $send) {
                self::expectNavigationFailure($send);
            }
        }

        foreach (['/private/webhooks/..', '/public/contracts/.', '/private/webhooks/%2e%2e', '/public/contracts/.%2E'] as $path) {
            self::expectNavigationFailure(static fn () => $executor->get($path, false, null, ResponseDecoder::object(...)));
        }

        self::assertSame(0, $transport->calls);
    }

    /**
     * Asserts a path rejection without relying on service-specific error text.
     *
     * @param callable(): mixed $send
     * @return void
     */
    private static function expectNavigationFailure(callable $send): void
    {
        try {
            $send();
            self::fail('A navigation segment must be rejected before dispatch.');
        } catch (InvalidArgumentException) {
        }
    }

    /**
     * Prevents rejected opaque identifiers from entering captured exception arguments.
     */
    public function testRejectedIdentifiersAreAbsentFromExceptionTraces(): void
    {
        $transport = new class () implements ClientInterface {
            /**
             * Signals that validation unexpectedly allowed the request to dispatch.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new HttpResponse(200, [], '{}');
            }
        };
        $client = new Client(
            new Config('https://example.test', new Credentials('1|synthetic-token', 'synthetic-secret')),
            $transport,
            new HttpFactory(),
        );
        $canary = 'PATH_TRACE_CANARY';
        $identifier = str_repeat('a', PathSegment::MAX_INPUT_BYTES).$canary;
        $executor = new Executor(new Config('https://example.test'), $transport, new HttpFactory());
        $previous = ini_set('zend.exception_ignore_args', '0');

        try {
            foreach ([
                static fn () => $client->platform()->publicContract($identifier),
                static fn () => $client->orders()->get($identifier),
                static fn () => $client->verification()->identity($identifier),
                static fn () => $client->webhooks()->get($identifier),
                static fn () => $executor->get('/'.str_repeat('a', Executor::MAX_PATH_BYTES).$canary, false, null, ResponseDecoder::object(...)),
            ] as $send) {
                try {
                    $send();
                    self::fail('The oversized identifier must be rejected before dispatch.');
                } catch (InvalidArgumentException $exception) {
                    self::assertStringNotContainsString($canary, print_r($exception->getTrace(), true));
                }
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Bounds paths supplied directly to the executor before URL construction.
     */
    public function testExecutorPathBoundary(): void
    {
        $transport = new class () implements ClientInterface {
            public int $calls = 0;

            /**
             * Returns one valid response for an accepted maximum-length path.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->calls++;

                return new HttpResponse(200, [], '{"state":0,"message":"OK","meta":{"request_id":"r","correlation_id":"c","timestamp":"2026-12-05T14:00:00+04:00"},"result":{}}');
            }
        };
        $executor = new Executor(new Config('https://example.test'), $transport, new HttpFactory());

        $executor->get('/'.str_repeat('a', Executor::MAX_PATH_BYTES - 1), false, null, ResponseDecoder::object(...));
        self::assertSame(1, $transport->calls);

        try {
            $executor->get('/'.str_repeat('a', Executor::MAX_PATH_BYTES), false, null, ResponseDecoder::object(...));
            self::fail('The executor must reject an oversized path before dispatch.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('request path', $exception->getMessage());
        }

        self::assertSame(1, $transport->calls);
    }
}
