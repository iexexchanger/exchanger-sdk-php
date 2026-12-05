<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Upload;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\ResponseDecoder;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use stdClass;

/**
 * Verifies the representation delivered to the real PSR-18 entry point.
 */
final class HttpExecutorTest extends TestCase
{
    private const string SECRET = 'contract-test-synthetic-secret';

    /**
     * Signs the actual sorted query while preserving array indices and opaque cursor values.
     */
    public function testSignedQueryUsesCanonicalIndexedPairs(): void
    {
        $history = [];
        $executor = $this->executor($history, $this->success());
        $cursor = 'next+/= value';
        $response = $executor->get('/private/reviews', true, null, ResponseDecoder::list(...), [
            'cursor' => $cursor,
            'filter' => ['status' => [2 => 'completed', 9 => 'paid'], 'name' => 'Салют!', 'verified' => false],
            'exclude' => null,
            'sort' => ['-id', 'created_at'],
        ]);

        self::assertSame([], $response->result);
        self::assertCount(1, $history);
        $query = 'cursor=next%2B%2F%3D%20value'
            .'&filter%5Bname%5D=%D0%A1%D0%B0%D0%BB%D1%8E%D1%82%21'
            .'&filter%5Bstatus%5D%5B2%5D=completed&filter%5Bstatus%5D%5B9%5D=paid&filter%5Bverified%5D=0'
            .'&sort%5B0%5D=-id&sort%5B1%5D=created_at';
        self::assertSame($query, $history[0]->getUri()->getQuery());
        self::assertSame('', (string) $history[0]->getBody());
        $this->assertSigned($history[0], 'GET', '/api/v3/private/reviews', $query, '', '');
    }

    /**
     * Preserves caller-saved JSON bytes and key on replay while changing the nonce.
     */
    public function testJsonReplayKeepsBodyAndKeyWithFreshSignatures(): void
    {
        $history = [];
        $executor = $this->executor(
            $history,
            $this->success(new stdClass()),
            $this->success(new stdClass(), [
                'idempotency-replayed' => 'true',
                'X-RateLimit-Limit' => '120',
                'x-api-quota-month-remaining' => 'unlimited',
            ]),
        );
        $bytes = " {\n\"amount\": \"12.340000000000000001\", \"snapshot\": {\"signature\": \"old+/=\"}\n}\n";
        $key = 'my-durable-order-key';
        $path = '/private/exchange/orders';
        $options = (new RequestOptions(locale: 'ru'))->withIdempotencyKey($key);

        $first = $executor->request('POST', $path, true, $options, ResponseDecoder::object(...), body: $bytes);
        $second = $executor->request('POST', $path, true, $options, ResponseDecoder::object(...), body: $bytes);

        self::assertCount(2, $history);
        foreach ($history as $request) {
            self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
            self::assertSame('ru', $request->getHeaderLine('X-Locale'));
            self::assertSame($key, $request->getHeaderLine('Idempotency-Key'));
            self::assertSame($bytes, (string) $request->getBody());
            $this->assertSigned($request, 'POST', '/api/v3'.$path, '', $bytes, $key);
        }

        self::assertNotSame($history[0]->getHeaderLine('X-Api-Nonce'), $history[1]->getHeaderLine('X-Api-Nonce'));
        self::assertFalse($first->metadata->idempotencyReplayed);
        self::assertTrue($second->metadata->idempotencyReplayed);
        self::assertSame('120', $second->metadata->rateLimit()['limit']);
        self::assertSame('unlimited', $second->metadata->quota()['monthRemaining']);
    }

    /**
     * Signs the file bytes alone while rebuilding the multipart framing on a replay.
     */
    public function testMultipartSignatureUsesTheSingleFileDigest(): void
    {
        $history = [];
        $executor = $this->executor($history, $this->success(new stdClass()), $this->success(new stdClass()));
        $file = new Upload('receipt.pdf', "\0raw\r\ncontent\xFF", 'application/pdf');
        $options = new RequestOptions(idempotencyKey: 'durable-receipt-key');
        $path = '/private/exchange/orders/example/receipts';

        $executor->request('POST', $path, true, $options, ResponseDecoder::object(...), upload: $file);
        $executor->request('POST', $path, true, $options, ResponseDecoder::object(...), upload: $file);

        self::assertCount(2, $history);
        foreach ($history as $request) {
            self::assertSame('durable-receipt-key', $request->getHeaderLine('Idempotency-Key'));
            $contentType = $request->getHeaderLine('Content-Type');
            self::assertStringStartsWith('multipart/form-data; boundary=', $contentType);
            $boundary = substr($contentType, strlen('multipart/form-data; boundary='));
            self::assertSame(
                "--$boundary\r\nContent-Disposition: form-data; name=\"file\"; filename=\"receipt.pdf\"\r\n"
                ."Content-Type: application/pdf\r\n\r\n".$file->contents."\r\n--$boundary--\r\n",
                (string) $request->getBody(),
            );
            $this->assertSigned($request, 'POST', '/api/v3'.$path, '', $file->contents, 'durable-receipt-key');
        }

        self::assertNotSame($history[0]->getHeaderLine('Content-Type'), $history[1]->getHeaderLine('Content-Type'));
        self::assertNotSame($history[0]->getHeaderLine('X-Api-Nonce'), $history[1]->getHeaderLine('X-Api-Nonce'));
    }

    /**
     * Preserves applied pagination, sort, summary, and custom envelope fields.
     */
    public function testResponsePreservesListMetadataAndOriginalShapes(): void
    {
        $history = [];
        $executor = $this->executor($history, $this->success([], [], [
            'pagination' => ['mode' => 'cursor', 'next_cursor' => 'opaque+/', 'has_more' => true],
            'filters' => [],
            'sort' => ['-id'],
            'summary' => ['total' => '12.3400'],
            'future_extension' => ['flag' => true],
        ]));

        $result = $executor->get('/private/partner/exchanges', true, null, ResponseDecoder::list(...));
        self::assertEquals((object) ['mode' => 'cursor', 'next_cursor' => 'opaque+/', 'has_more' => true], $result->metadata->pagination);
        self::assertSame([], $result->metadata->filters);
        self::assertSame(['-id'], $result->metadata->sort);
        self::assertEquals((object) ['total' => '12.3400'], $result->metadata->summary);
        self::assertNotNull($result->metadata->envelope);
        self::assertObjectHasProperty('future_extension', $result->metadata->envelope);
    }

    /**
     * Rejects raw invalid JSON before invoking the transport.
     */
    public function testInvalidRawJsonDoesNotReachTransport(): void
    {
        $history = [];
        $executor = $this->executor($history, $this->success(new stdClass()));

        try {
            $executor->request('POST', '/private/reviews', true, null, ResponseDecoder::object(...), body: '{"message":');
            self::fail('An invalid raw payload must fail locally.');
        } catch (InvalidArgumentException) {
            self::assertSame([], $history);
        }
    }

    /**
     * Calculates the expected HMAC independently from the SDK's signer.
     *
     * @param RequestInterface $request
     * @param string $method
     * @param string $path
     * @param string $query
     * @param string $payload JSON bytes or the file contents for a multipart operation.
     * @param string $key
     * @return void
     */
    private function assertSigned(
        RequestInterface $request,
        string $method,
        string $path,
        string $query,
        string $payload,
        string $key,
    ): void {
        self::assertSame($method, $request->getMethod());
        self::assertSame($path, $request->getUri()->getPath());
        self::assertSame('v2', $request->getHeaderLine('X-Api-Signature-Version'));
        self::assertSame('Bearer 3|synthetic-contract-token', $request->getHeaderLine('Authorization'));

        $canonical = implode("\n", [
            'v2',
            $method,
            $path,
            $query,
            hash('sha256', $payload),
            $request->getHeaderLine('X-Api-Timestamp'),
            $request->getHeaderLine('X-Api-Nonce'),
            $key,
        ]);
        self::assertSame('sha256='.hash_hmac('sha256', $canonical, self::SECRET), $request->getHeaderLine('X-Api-Signature'));
    }

    /**
     * Sets up the standard PSR-18 entry point and captures its final requests.
     *
     * @param list<RequestInterface> $history
     * @param HttpResponse ...$responses
     * @return Executor
     */
    private function executor(array &$history, HttpResponse ...$responses): Executor
    {
        $handler = HandlerStack::create(new MockHandler(array_values($responses)));
        $handler->push(Middleware::mapRequest(static function (RequestInterface $request) use (&$history): RequestInterface {
            $history[] = $request;

            return $request;
        }));

        return new Executor(
            new Config('https://exchanger.example', new Credentials('3|synthetic-contract-token', self::SECRET)),
            new HttpClient(['handler' => $handler]),
            new HttpFactory(),
        );
    }

    /**
     * Returns a standard API success envelope for transport-level tests.
     *
     * @param list<mixed>|stdClass $result
     * @param array<string, string> $headers
     * @param array<string, mixed> $metadata
     * @return HttpResponse
     */
    private function success(array|stdClass $result = [], array $headers = [], array $metadata = []): HttpResponse
    {
        return new HttpResponse(200, $headers, json_encode([
            'state' => 0,
            'message' => 'OK',
            'result' => $result,
            'meta' => [
                'request_id' => 'request-contract-test',
                'correlation_id' => 'correlation-contract-test',
                'timestamp' => '2026-12-05T14:00:00+04:00',
            ] + $metadata,
        ], JSON_THROW_ON_ERROR));
    }
}
