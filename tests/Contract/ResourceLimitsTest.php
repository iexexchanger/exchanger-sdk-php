<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Psr7\Response as HttpResponse;
use GuzzleHttp\Psr7\HttpFactory;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Internal\Http\CanonicalQuery;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\ResponseDecoder;
use InvalidArgumentException;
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
