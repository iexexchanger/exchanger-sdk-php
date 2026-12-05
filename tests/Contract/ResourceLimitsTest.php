<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Psr7\Response as HttpResponse;
use GuzzleHttp\Psr7\HttpFactory;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Exchange\CreateOrderRequest;
use IEXExchanger\Sdk\Api\Exchange\QuoteRequest;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Client;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Api\Upload;
use IEXExchanger\Sdk\Internal\Http\CanonicalQuery;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\JsonRequestBudget;
use IEXExchanger\Sdk\Internal\Http\ResponseDecoder;
use InvalidArgumentException;
use JsonSerializable;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Exercises resource limits before expensive query sorting or JSON object allocation.
 */
final class ResourceLimitsTest extends TestCase
{
    /**
     * Accepts a file at the configured boundary and rejects the next byte before dispatch.
     */
    public function testUploadByteBudgetAtExecutorBoundary(): void
    {
        $transport = new class (self::envelope([])) implements ClientInterface {
            public int $calls = 0;

            /**
             * Stores a valid response for accepted uploads.
             *
             * @param string $body
             */
            public function __construct(private string $body)
            {
            }

            /**
             * Counts requests after multipart preparation.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->calls++;

                return new HttpResponse(200, [], $this->body);
            }
        };
        $executor = new Executor(
            new Config('https://example.test', maxUploadBytes: 4),
            $transport,
            new HttpFactory(),
        );

        $executor->request('POST', '/private/upload', false, null, ResponseDecoder::list(...), upload: new Upload('file.txt', 'abcd'));
        self::assertSame(1, $transport->calls);

        try {
            $executor->request('POST', '/private/upload', false, null, ResponseDecoder::list(...), upload: new Upload('file.txt', 'abcde'));
            self::fail('A file above the configured limit must fail before dispatch.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('file size limit', $exception->getMessage());
        }

        self::assertSame(1, $transport->calls);
    }

    /**
     * Applies the same pre-dispatch file bound to all three public upload services.
     */
    public function testAllUploadServicesRejectOversizedFilesBeforeDispatch(): void
    {
        $transport = new class (self::envelope([])) implements ClientInterface {
            public int $calls = 0;

            /**
             * Stores a valid response if an upload unexpectedly reaches dispatch.
             *
             * @param string $body
             */
            public function __construct(private string $body)
            {
            }

            /**
             * Signals unexpected dispatch after an oversized upload.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->calls++;

                return new HttpResponse(200, [], $this->body);
            }
        };
        $client = new Client(
            new Config('https://example.test', new Credentials('1|synthetic-token', 'synthetic-secret'), maxUploadBytes: 4),
            $transport,
            new HttpFactory(),
        );
        $file = new Upload('file.txt', 'abcde');

        foreach ([
            static fn () => $client->exchange()->uploadRouteFieldFile(1, 'in', 1, $file),
            static fn () => $client->orders()->attachReceipt(1, $file, 'fixture-key'),
            static fn () => $client->verification()->commitUploadIntent('fixture-intent', $file),
        ] as $send) {
            try {
                $send();
                self::fail('The oversized file must be rejected by every upload service.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('file size limit', $exception->getMessage());
            }
        }

        self::assertSame(0, $transport->calls);
    }

    /**
     * Rejects raw and structured JSON before dispatch when their request budget is exceeded.
     */
    public function testJsonRequestBudgetStopsOversizedBodiesBeforeDispatch(): void
    {
        $transport = new class (self::envelope([])) implements ClientInterface {
            public int $calls = 0;

            /**
             * Stores a valid response for the one accepted JSON request.
             *
             * @param string $body
             */
            public function __construct(private string $body)
            {
            }

            /**
             * Counts valid requests delivered to the transport.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->calls++;

                return new HttpResponse(200, [], $this->body);
            }
        };
        $executor = new Executor(
            new Config('https://example.test', maxRequestBodyBytes: 12),
            $transport,
            new HttpFactory(),
        );

        self::assertSame('{"x":"abcd"}', Executor::encodeJson(['x' => 'abcd'], 12));
        $executor->request('POST', '/private/example', false, null, ResponseDecoder::list(...), body: ['x' => 'abcd']);
        self::assertSame(1, $transport->calls);

        foreach (['{"x":"abcde"}', ['x' => 'abcde'], ['x' => str_repeat('a', 13)]] as $body) {
            try {
                $executor->request('POST', '/private/example', false, null, ResponseDecoder::list(...), body: $body);
                self::fail('The oversized JSON body must fail before dispatch.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('body size limit', $exception->getMessage());
            }
        }

        self::assertSame(1, $transport->calls);
    }

    /**
     * Rejects custom serializers before they can expand beyond the source budget.
     */
    public function testJsonRequestBudgetRejectsCustomSerializerExpansion(): void
    {
        $body = new class () extends \stdClass implements JsonSerializable {
            public bool $called = false;

            /**
             * Would expand an apparently small object into a large payload.
             *
             * @return array<string, string>
             */
            public function jsonSerialize(): array
            {
                $this->called = true;

                return ['data' => str_repeat('x', 1_000_000)];
            }
        };

        foreach ([$body, ['nested' => $body]] as $input) {
            try {
                Executor::encodeJson($input, 128);
                self::fail('A custom serializer must be rejected before it is called.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('standard objects', $exception->getMessage());
            }
        }

        self::assertFalse($body->called);
    }

    /**
     * Applies the same explicit JSON budget when callers persist order bytes for retries.
     */
    public function testOrderRequestJsonExportUsesConfiguredBudget(): void
    {
        $order = new CreateOrderRequest(new QuoteRequest('1', routeId: 1), fromRequisite: 'customer-reference');
        $encoded = $order->toJson();

        self::assertSame($encoded, $order->toJson(strlen($encoded)));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('body size limit');
        $order->toJson(strlen($encoded) - 1);
    }

    /**
     * Stops a very wide structured body before constructing encoded JSON.
     */
    public function testJsonRequestBudgetBoundsStructuralNodes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('structural node limit');
        Executor::encodeJson(array_fill(0, 50_000, null));
    }

    /**
     * Rejects control characters before JSON encoding expands them sixfold.
     */
    public function testJsonRequestBudgetCountsControlCharacterEscapesBeforeEncoding(): void
    {
        $body = ['data' => str_repeat("\0", 699_050)];
        self::assertLessThan(Config::DEFAULT_MAX_REQUEST_BODY_BYTES, strlen($body['data']));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('body size limit');
        JsonRequestBudget::assertWithinLimit($body, Config::DEFAULT_MAX_REQUEST_BODY_BYTES);
    }

    /**
     * Preserves a UTF-8 body that reaches the exact encoded byte boundary.
     */
    public function testJsonRequestBudgetAcceptsNearLimitUnescapedUnicode(): void
    {
        $body = ['x' => str_repeat('é', 2_097_148)];
        $encoded = Executor::encodeJson($body, Config::DEFAULT_MAX_REQUEST_BODY_BYTES);

        self::assertSame(Config::DEFAULT_MAX_REQUEST_BODY_BYTES, strlen($encoded));
    }

    /**
     * Counts quotes, backslashes, and Unicode line terminators in object keys.
     */
    public function testJsonRequestBudgetCountsEscapedObjectKeysAtExactBoundary(): void
    {
        $body = (object) ['"\\'."\u{2028}\u{2029}" => "\b\t\n\f\r"];
        $encoded = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);

        JsonRequestBudget::assertWithinLimit($body, strlen($encoded));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('body size limit');
        JsonRequestBudget::assertWithinLimit($body, strlen($encoded) - 1);
    }

    /**
     * Accepts the final allowed query parameter and rejects the next one.
     */
    public function testCanonicalQueryPairBudget(): void
    {
        $query = ['filter' => range(0, 1_023)];
        $encoded = CanonicalQuery::encode($query);

        self::assertSame(1_024, substr_count($encoded, '='));

        $query['filter'][] = 1_024;
        $this->expectException(InvalidArgumentException::class);
        CanonicalQuery::encode($query);
    }

    /**
     * Checks the complete encoded URL size, including percent expansion.
     */
    public function testCanonicalQueryByteBudget(): void
    {
        self::assertSame(65_536, strlen(CanonicalQuery::encode(['q' => str_repeat('a', 65_534)])));

        $this->expectException(InvalidArgumentException::class);
        CanonicalQuery::encode(['q' => str_repeat(' ', 21_845)]);
    }

    /**
     * Charges omitted null values against the total traversal budget.
     */
    public function testCanonicalQueryBoundsNullEntries(): void
    {
        self::assertSame('', CanonicalQuery::encode(array_fill(0, 65_536, null)));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('input entries');
        CanonicalQuery::encode(array_fill(0, 65_537, null));
    }

    /**
     * Rejects an oversized nested array before visiting its empty children.
     */
    public function testCanonicalQueryBoundsNestedEmptyArrays(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('input entries');
        CanonicalQuery::encode(['filter' => array_fill(0, 65_536, [])]);
    }

    /**
     * Includes later siblings after a large nested array in the total budget.
     */
    public function testCanonicalQueryBoundsEntriesAcrossSiblingArrays(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('input entries');
        CanonicalQuery::encode([
            'first' => array_fill(0, 65_535, null),
            'second' => null,
        ]);
    }

    /**
     * Skips empty subtrees without constructing a long path for each child.
     */
    public function testCanonicalQuerySkipsWideEmptySubtreesUnderLongPrefix(): void
    {
        $longName = str_repeat('x', 60_000);

        self::assertSame('', CanonicalQuery::encode([
            $longName => array_fill(0, 65_535, []),
        ]));
    }

    /**
     * Bounds intermediate paths when nonempty subtrees contain only omitted values.
     */
    public function testCanonicalQueryBoundsLongOmittedSubtreePaths(): void
    {
        $longName = str_repeat('x', 60_000);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('intermediate path budget');
        CanonicalQuery::encode([
            $longName => array_fill(0, 80, ['omitted' => null]),
        ]);
    }

    /**
     * Counts only structure outside JSON strings, including escaped quotes.
     */
    public function testJsonTokenBudgetPreservesQuotedPunctuation(): void
    {
        $message = '{[],: "quoted" \\ escaped';
        $body = self::envelope([], $message);
        $response = (new ResponseDecoder(maxResponseTokens: 18))
            ->decode(new HttpResponse(200, [], $body), ResponseDecoder::list(...));

        self::assertSame([], $response->result);
        self::assertSame($message, $response->message);

        $this->expectException(ProtocolException::class);
        (new ResponseDecoder(maxResponseTokens: 17))
            ->decode(new HttpResponse(200, [], $body), ResponseDecoder::list(...));
    }

    /**
     * Rejects a compact array of objects below the byte limit before materializing it.
     */
    public function testWideJsonResponseExceedsDefaultTokenBudget(): void
    {
        $body = self::envelope(array_fill(0, 10_000, ['x' => 'a', 'y' => 'b', 'z' => 'c']));
        self::assertLessThan(Config::DEFAULT_MAX_RESPONSE_BYTES, strlen($body));

        $this->expectException(ProtocolException::class);
        $this->expectExceptionMessage('JSON token limit');
        (new ResponseDecoder())
            ->decode(new HttpResponse(200, [], $body), ResponseDecoder::list(...));
    }

    /**
     * Applies the caller's token budget through the public executor path.
     */
    public function testExecutorUsesConfiguredTokenBudget(): void
    {
        $transport = new class (self::envelope([])) implements ClientInterface {
            /**
             * Captures the response bytes for this transport stub.
             *
             * @param string $body
             */
            public function __construct(private string $body)
            {
            }

            /**
             * Returns a valid envelope with more structure than the configured budget.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new HttpResponse(200, [], $this->body);
            }
        };
        $executor = new Executor(
            new Config('https://example.test', maxResponseTokens: 17),
            $transport,
            new HttpFactory(),
        );

        $this->expectException(ProtocolException::class);
        $this->expectExceptionMessage('JSON token limit');
        $executor->get('/public/ping', false, null, ResponseDecoder::list(...));
    }

    /**
     * Keeps large legitimate responses opt-in under an explicit caller budget.
     */
    public function testResponseByteBudgetCanBeRaised(): void
    {
        $body = self::envelope(['notice' => str_repeat('x', Config::DEFAULT_MAX_RESPONSE_BYTES)]);

        try {
            (new ResponseDecoder())
                ->decode(new HttpResponse(200, [], $body), ResponseDecoder::object(...));
            self::fail('The default response byte limit must reject this body.');
        } catch (ProtocolException $exception) {
            self::assertSame(200, $exception->metadata->httpStatus);
        }

        $decoded = (new ResponseDecoder(maxResponseBytes: strlen($body)))
            ->decode(new HttpResponse(200, [], $body), ResponseDecoder::object(...));
        self::assertIsString($decoded->result->notice);
        self::assertSame(Config::DEFAULT_MAX_RESPONSE_BYTES, strlen($decoded->result->notice));
    }

    /**
     * Builds a complete, valid API envelope around a result with a known shape.
     *
     * @param array<array-key, mixed> $result
     * @param string $message
     * @return string
     */
    private static function envelope(array $result, string $message = 'OK'): string
    {
        return json_encode([
            'state' => 0,
            'message' => $message,
            'result' => $result,
            'meta' => [
                'request_id' => 'test-request',
                'correlation_id' => 'test-correlation',
                'timestamp' => '2026-12-05T14:00:00+04:00',
            ],
        ], JSON_THROW_ON_ERROR);
    }
}
