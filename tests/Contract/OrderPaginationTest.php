<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Page;
use IEXExchanger\Sdk\Input\OrderFilter;
use IEXExchanger\Sdk\Resources\History;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exception\InputException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks lazy traversal at the transport boundary so a premature request,
 * a changed filter or a reused signature is observable on the wire.
 */
final class OrderPaginationTest extends TestCase
{
    /**
     * Advances numbered pages independently of the number of results on each page.
     * The final allowed request can have more data without making another call.
     *
     * @return void
     */
    public function testNumberedPagesRespectTheBudgetAndKeepOptions(): void
    {
        $handler = new MockHandler([
            self::page(self::numbered(3, 5, 5)),
            self::page(self::numbered(4, 5, 5)),
        ]);
        $pages = self::orders($handler)->pages(
            maxPages: 2,
            query: new Page(page: 3, perPage: 5, filter: ['status' => 'paid']),
            options: new Options(correlationId: 'sync-orders'),
        );

        self::assertCount(2, $handler);
        foreach ($pages as $index => $response) {
            $request = $handler->getLastRequest();
            self::assertNotNull($request);
            self::assertSame('sync-orders', $request->getHeaderLine('X-Correlation-Id'));
            self::assertSame('filter%5Bstatus%5D=paid&page='.($index + 3).'&per_page=5', $request->getUri()->getQuery());
            self::assertSame([], $response->data);
            self::assertSame($index + 3, $response->meta->pagination?->current_page);
        }

        self::assertCount(0, $handler);
    }

    /**
     * A cursor is opaque and can contain bytes reserved in a query string.
     * Reading a second page must use that token and a new signature.
     *
     * @return void
     */
    public function testCursorRoundTripAndServerStop(): void
    {
        $handler = new MockHandler([
            self::page(self::cursor(null, 'a+/= ', 'id')),
            self::page(self::cursor('a+/= ', null, 'id')),
        ]);
        $pages = self::orders($handler)->pages(5, Page::cursor(sort: 'id'));
        $pages->rewind();
        $first = $handler->getLastRequest();
        self::assertNotNull($first);
        self::assertSame('pagination=cursor&sort=id', $first->getUri()->getQuery());

        $pages->next();
        $second = $handler->getLastRequest();
        self::assertNotNull($second);
        self::assertSame('cursor=a%2B%2F%3D%20&pagination=cursor&sort=id', $second->getUri()->getQuery());
        self::assertNotSame($first->getHeaderLine('X-Api-Nonce'), $second->getHeaderLine('X-Api-Nonce'));

        $pages->next();
        self::assertFalse($pages->valid());
    }

    /**
     * A consumer can break immediately without fetching another page.
     *
     * @return void
     */
    public function testNoPrefetchWhenConsumerStops(): void
    {
        $handler = new MockHandler([self::page(self::numbered(1, 2))]);
        foreach (self::orders($handler)->pages(10) as $page) {
            self::assertSame(200, $page->meta->httpStatus);
            break;
        }
        self::assertCount(0, $handler);
    }

    /**
     * Detects cycles longer than one page before another request is dispatched.
     *
     * @return void
     */
    public function testRepeatedCursorCannotLoop(): void
    {
        $handler = new MockHandler([
            self::page(self::cursor('first', 'second')),
            self::page(self::cursor('second', 'first')),
        ]);

        $this->expectException(ProtocolException::class);
        $this->expectExceptionMessage('repeated cursor');
        iterator_to_array(self::orders($handler)->pages(10, Page::cursor('first')));
    }

    /**
     * Invalid continuation metadata cannot be treated as a successful full export.
     *
     * @param array<string, mixed>|null $pagination
     * @param Page|null $query
     * @return void
     */
    #[DataProvider('invalidPagination')]
    public function testInvalidContinuationFails(?array $pagination, ?Page $query = null): void
    {
        $handler = new MockHandler([self::page($pagination)]);
        $this->expectException(ProtocolException::class);
        iterator_to_array(self::orders($handler)->pages(1, $query));
    }

    /**
     * Covers contradictory metadata even when the next page is outside the request budget.
     *
     * @return iterable<string, array{array<string, mixed>|null, 1?: Page}>
     */
    public static function invalidPagination(): iterable
    {
        $page = self::numbered(1, 2);
        $cursor = self::cursor(null, null);
        $withoutCursor = array_diff_key($cursor, ['cursor' => true]);

        yield 'missing numbered page size' => [array_diff_key($page, ['per_page' => true]), new Page(perPage: 25)];
        yield 'missing cursor page size' => [array_diff_key($cursor, ['per_page' => true]), Page::cursor()];
        yield 'missing last page' => [array_diff_key($page, ['last_page' => true])];
        yield 'missing initial cursor echo' => [$withoutCursor, Page::cursor()];
        yield 'missing cursor echo on resume' => [$withoutCursor, Page::cursor('saved')];
        yield 'missing terminal cursor' => [array_diff_key($cursor, ['next_cursor' => true]), Page::cursor()];
        yield 'missing cursor order' => [array_diff_key($cursor, ['sort' => true]), Page::cursor()];
        yield 'wrong cursor echo' => [['cursor' => 'wrong'] + $cursor, Page::cursor('saved')];
        yield 'reversed cursor order' => [$cursor, Page::cursor(sort: 'id')];
        yield 'invalid cursor order' => [['sort' => ['id', '-id']] + $cursor, Page::cursor()];
        yield 'wrong initial default order' => [self::cursor(null, null, 'id'), Page::cursor()];
        yield 'cleared cursor echo' => [$cursor, Page::cursor('saved')];
        yield 'unexpected initial cursor' => [['cursor' => 'wrong'] + $cursor, Page::cursor()];
        yield 'missing next cursor' => [['has_more' => true] + $cursor, Page::cursor()];
        yield 'continued from last page' => [['last_page' => 1] + $page];
        yield 'invalid last page' => [['last_page' => '2'] + $page];
        yield 'invalid page size' => [['per_page' => 0] + $page];
        yield 'excessive page size' => [['per_page' => 101] + $page];
        yield 'null page size' => [['per_page' => null] + $page];
        yield 'non-integer page size' => [['per_page' => '25'] + $cursor, Page::cursor()];
        yield 'absent' => [null];
        yield 'wrong mode' => [self::cursor(null, 'new')];
        yield 'repeated page' => [self::numbered(2, 3)];
        yield 'invalid flag' => [['has_more' => 'false'] + $page];
    }

    /**
     * Reject an envelope that disagrees with the cursor direction, even when
     * both orderings are individually supported and the page is terminal.
     *
     * @return void
     */
    public function testCursorOrderMustMatchEnvelopeSortWhenPresent(): void
    {
        $handler = new MockHandler([self::page(self::cursor(null, null), ['id'])]);
        $this->expectException(ProtocolException::class);
        iterator_to_array(self::orders($handler)->pages(1, Page::cursor()));
    }

    /**
     * A saved token can carry an ascending direction. Only a fresh traversal
     * defaults to descending ID order when no explicit sort was requested.
     *
     * @return void
     */
    public function testCursorCanResumeAscendingOrderWithoutAnExplicitSort(): void
    {
        $handler = new MockHandler([
            self::page(self::cursor('saved', 'next', 'id'), ['id']),
            self::page(self::cursor('next', null, 'id'), ['id']),
        ]);
        self::assertCount(2, iterator_to_array(self::orders($handler)->pages(2, Page::cursor('saved'))));
    }

    /**
     * The first response determines the server default when the caller omitted per_page.
     * A changed size can skip rows or return them twice on a later numbered page.
     *
     * @return void
     */
    public function testDefaultPageSizeCannotChangeBetweenResponses(): void
    {
        $handler = new MockHandler([
            self::page(self::numbered(1, 2, 10)),
            self::page(self::numbered(2, 2, 20)),
        ]);
        $this->expectException(ProtocolException::class);
        iterator_to_array(self::orders($handler)->pages(2));
    }

    /**
     * The server may infer the sort from a saved cursor. Subsequent responses
     * must preserve that direction even if the client omitted the sort parameter.
     *
     * @return void
     */
    public function testCursorOrderCannotChangeDuringTraversal(): void
    {
        $handler = new MockHandler([
            self::page(self::cursor('saved', 'other', 'id')),
            self::page(self::cursor('other', null, '-id')),
        ]);
        $this->expectException(ProtocolException::class);
        iterator_to_array(self::orders($handler)->pages(2, Page::cursor('saved')));
    }

    /**
     * Reusing a customer search form for another request must not edit an
     * existing traversal. Keep zero and false as explicit query parameters.
     *
     * @return void
     */
    public function testReferencedFiltersRemainStableWhenTheFormChanges(): void
    {
        $status = 'paid';
        $amount = '0.00';
        $page = new Page(filter: ['status' => [&$status], 'amount_min' => &$amount, 'flag' => false, 'number' => 0]);
        $status = 'refunded';
        $amount = '100.00';
        self::assertSame(
            ['status' => ['paid'], 'amount_min' => '0.00', 'flag' => false, 'number' => 0],
            $page->advance(2)->parameters()['filter'],
        );
    }

    /**
     * Preserves decimal scale and multiple public status keys in the canonical query.
     * A routine diagnostic must never expose customer search terms.
     *
     * @return void
     */
    public function testTypedOrderFilterKeepsExactDecimalStrings(): void
    {
        $handler = new MockHandler([self::page(null)]);
        $filter = new OrderFilter(
            status: ['paid', 'completed'],
            email: 'private@example.test',
            amountMin: '0.0100',
            amountMax: '99999999999999999.000001',
        );

        self::orders($handler)->list(Page::cursor(filter: $filter));

        $request = $handler->getLastRequest();
        self::assertNotNull($request);
        self::assertSame(
            'filter%5Bamount_max%5D=99999999999999999.000001&filter%5Bamount_min%5D=0.0100'.
            '&filter%5Bemail%5D=private%40example.test&filter%5Bstatus%5D%5B0%5D=paid'.
            '&filter%5Bstatus%5D%5B1%5D=completed&pagination=cursor',
            $request->getUri()->getQuery(),
        );
        self::assertStringNotContainsString('private', json_encode($filter, JSON_THROW_ON_ERROR));
        self::assertStringNotContainsString('private', print_r($filter, true));
    }

    /**
     * The array form of a filter cannot introduce conflicting statuses or
     * floating-point amounts that have already lost decimal precision.
     *
     * @param array<string, mixed> $filter
     * @return void
     */
    #[DataProvider('invalidFilters')]
    public function testRejectsAmbiguousOrderFilters(array $filter): void
    {
        $this->expectException(InputException::class);
        self::orders(new MockHandler())->list(new Page(filter: $filter));
    }

    /**
     * Exercises each monetary boundary and the two mutually exclusive status lookups.
     *
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidFilters(): iterable
    {
        yield 'lower bound' => [['amount_min' => 0.02]];
        yield 'upper bound' => [['amount_max' => 1.01]];
        yield 'ambiguous status' => [['status' => 'paid', 'status_id' => 7]];
        yield 'empty status list' => [['status' => []]];
        yield 'empty status item' => [['status' => [null]]];
        yield 'missing filter value' => [['currency' => null]];
        yield 'nested filter' => [['status' => ['value' => 'paid']]];
    }

    /**
     * A zero traversal budget must fail before any network activity.
     *
     * @return void
     */
    public function testRejectsInvalidBudget(): void
    {
        $this->expectException(InputException::class);
        iterator_to_array(self::orders(new MockHandler())->pages(0));
    }

    /**
     * The server supports only the technical identifier for cursor sorting.
     *
     * @return void
     */
    public function testCursorCannotSortByCustomerFields(): void
    {
        $this->expectException(InputException::class);
        Page::cursor(sort: 'created_at');
    }

    /**
     * Supplies the numbered metadata needed for continuation. Callers can
     * remove individual keys to test an incomplete response in isolation.
     *
     * @param int $current Position being returned.
     * @param int $last Final position advertised by the server.
     * @param int $size Effective limit for the original query.
     * @return array<string, mixed>
     */
    private static function numbered(int $current, int $last, int $size = 25): array
    {
        return [
            'mode' => 'page', 'per_page' => $size, 'current_page' => $current, 'last_page' => $last,
            'total' => $last * $size, 'from' => null, 'to' => null, 'has_more' => $current < $last,
        ];
    }

    /**
     * Represents both ends of a cursor window explicitly, including the null
     * values for a first request or a completed export.
     *
     * @param string|null $current Opaque token echoed by the server.
     * @param string|null $next Position for the next request, if applicable.
     * @param string $sort Effective ID order reported in pagination.
     * @return array<string, mixed>
     */
    private static function cursor(?string $current, ?string $next, string $sort = '-id'): array
    {
        return [
            'mode' => 'cursor', 'per_page' => 25, 'cursor' => $current, 'next_cursor' => $next,
            'sort' => [$sort], 'has_more' => $next !== null,
        ];
    }

    /**
     * Queues one empty order list with the requested pagination metadata.
     *
     * @param array<string, mixed>|null $pagination
     * @param list<string>|null $sort Optional sort echoed separately in the envelope.
     * @return Response
     */
    private static function page(?array $pagination, ?array $sort = null): Response
    {
        return new Response(200, [], json_encode([
            'state' => 0,
            'message' => 'OK',
            'meta' => [
                'request_id' => 'page',
                'correlation_id' => 'sync-orders',
                'timestamp' => '2026-12-31T11:15:00Z',
                'pagination' => $pagination,
                ...($sort === null ? [] : ['sort' => $sort]),
            ],
            'result' => [],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Uses a real signing pipeline with a synthetic token and a local Guzzle mock.
     *
     * @param MockHandler $handler
     * @return History
     */
    private static function orders(MockHandler $handler): History
    {
        $client = new Exchanger(
            new Configuration('https://exchange.example', new Credentials('1|test', 'synthetic-secret'), http: new HttpClient(['handler' => $handler])),
        );

        return $client->history;
    }
}
