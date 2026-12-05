<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\ResponseDecoder;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use stdClass;

/**
 * Checks byte limits and cursor positions at both PSR HTTP stream boundaries.
 */
final class HttpStreamBoundaryTest extends TestCase
{
    private const string SECRET = 'synthetic-stream-secret';

    /**
     * Accepts a legal catalog-sized response without removing the configured bound.
     */
    public function testResponseLimitIsConfigurable(): void
    {
        $largeValue = str_repeat('x', 1_100_000);
        $envelope = self::successEnvelope((object) ['description' => $largeValue]);

        $decoded = (new ResponseDecoder())->decode(new HttpResponse(200, [], $envelope), ResponseDecoder::object(...));
        self::assertSame($largeValue, $decoded->result->description);

        $this->expectException(ProtocolException::class);
        (new ResponseDecoder(1_000_000))->decode(new HttpResponse(200, [], $envelope), ResponseDecoder::object(...));
    }

    /**
     * Reads a seekable response from byte zero even when a PSR client leaves it at EOF.
     */
    public function testResponseStreamAtEofIsRewound(): void
    {
        $stream = (new HttpFactory())->createStream(self::successEnvelope((object) ['value' => 'complete']));
        $stream->seek(0, SEEK_END);

        $response = (new ResponseDecoder())->decode(new HttpResponse(200, [], $stream), ResponseDecoder::object(...));

        self::assertSame('complete', $response->result->value);
    }

    /**
     * Sends the complete signed bytes when a compliant stream factory starts at EOF.
     */
    public function testOutgoingStreamAtEofIsRewoundBeforeTransport(): void
    {
        $body = '{"amount":"12.3400"}';
        $envelope = self::successEnvelope(new stdClass());
        $transport = new class ($envelope) implements ClientInterface {
            public ?RequestInterface $request = null;

            public ?string $receivedBody = null;

            /**
             * Returns a synthetic success after reading from the cursor seen by PSR-18.
             *
             * @param string $envelope
             */
            public function __construct(private string $envelope)
            {
            }

            /**
             * Captures the exact remaining request body before returning a response.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->request = $request;
                $this->receivedBody = $request->getBody()->getContents();

                return new HttpResponse(200, [], $this->envelope);
            }
        };
        $streamFactory = new class () implements StreamFactoryInterface {
            /**
             * Constructs the supplied bytes but exposes the stream at its end.
             *
             * @param string $content
             * @return StreamInterface
             */
            public function createStream(string $content = ''): StreamInterface
            {
                $stream = (new HttpFactory())->createStream($content);
                $stream->seek(0, SEEK_END);

                return $stream;
            }

            /**
             * Delegates file-backed streams to the standard PSR-17 factory.
             *
             * @param string $filename
             * @param string $mode
             * @return StreamInterface
             */
            public function createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface
            {
                return (new HttpFactory())->createStreamFromFile($filename, $mode);
            }

            /**
             * Delegates resource-backed streams to the standard PSR-17 factory.
             *
             * @param resource $resource
             * @return StreamInterface
             */
            public function createStreamFromResource($resource): StreamInterface
            {
                return (new HttpFactory())->createStreamFromResource($resource);
            }
        };

        $executor = new Executor(
            new Config('https://exchanger.example', new Credentials('3|synthetic-token', self::SECRET)),
            $transport,
            new HttpFactory(),
            $streamFactory,
        );
        $executor->request('POST', '/private/reviews', true, null, ResponseDecoder::object(...), body: $body);

        self::assertSame($body, $transport->receivedBody);
        self::assertNotNull($transport->request);
        $request = $transport->request;
        $canonical = implode("\n", [
            'v2',
            'POST',
            '/api/v3/private/reviews',
            '',
            hash('sha256', $body),
            $request->getHeaderLine('X-Api-Timestamp'),
            $request->getHeaderLine('X-Api-Nonce'),
            '',
        ]);
        self::assertSame('sha256='.hash_hmac('sha256', $canonical, self::SECRET), $request->getHeaderLine('X-Api-Signature'));
    }

    /**
     * Encodes a minimal successful response without endpoint-specific assumptions.
     *
     * @param stdClass $result
     * @return string
     */
    private static function successEnvelope(stdClass $result): string
    {
        return json_encode([
            'state' => 0,
            'message' => 'OK',
            'result' => $result,
            'meta' => [
                'request_id' => 'req-stream',
                'correlation_id' => 'corr-stream',
                'timestamp' => '2026-12-05T14:00:00+04:00',
            ],
        ], JSON_THROW_ON_ERROR);
    }
}
