<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use Generator;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Page;
use IEXExchanger\Sdk\Response;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Exercises each collection through its public iterator, including endpoints
 * that nest their list inside a named server result field.
 */
final class CollectionPagesTest extends TestCase
{
    /**
     * Inspects each iterator's final request and unwrapped response.
     * The server can return fewer entries than the requested page size.
     *
     * @param string $path
     * @param string|null $key
     * @return void
     */
    #[DataProvider('collections')]
    public function testIteratorUsesItsOwnEndpoint(string $path, ?string $key): void
    {
        $handler = new MockHandler([self::response($key, [])]);
        $iterator = self::pages($path, self::client($handler), new Page(perPage: 10));
        self::assertCount(1, $handler);

        $responses = iterator_to_array($iterator);
        self::assertCount(1, $responses);
        self::assertSame([], $responses[0]->data);
        self::assertSame('batch', $responses[0]->meta->requestId);

        $request = $handler->getLastRequest();
        self::assertNotNull($request);
        self::assertSame('/api/v3/private/'.$path, $request->getUri()->getPath());
        self::assertSame('per_page=10', $request->getUri()->getQuery());
    }

    /**
     * Oversized pages fail before any item decoder sees an intentionally malformed record.
     *
     * @param string $path
     * @param string|null $key
     * @return void
     */
    #[DataProvider('collections')]
    public function testIteratorRejectsOversizedResponses(string $path, ?string $key): void
    {
        $handler = new MockHandler([self::response($key, array_fill(0, 101, ['unexpected' => $path]))]);
        $this->expectException(ProtocolException::class);
        $this->expectExceptionMessage('page exceeds');
        iterator_to_array(self::pages($path, self::client($handler), new Page()));
    }

    /**
     * A smaller requested window also limits decoding. An invalid item must
     * never mask an oversized result, including a list inside a named wrapper.
     *
     * @param string $path Endpoint being exercised.
     * @param string|null $key Optional result wrapper for that endpoint.
     * @return void
     */
    #[DataProvider('collections')]
    public function testExplicitPageSizeLimitsItemDecoding(string $path, ?string $key): void
    {
        $handler = new MockHandler([self::response($key, [['unexpected' => $path], ['unexpected' => $path]])]);
        $this->expectException(ProtocolException::class);
        $this->expectExceptionMessage('page exceeds');
        iterator_to_array(self::pages($path, self::client($handler), new Page(perPage: 1)));
    }

    /**
     * Associates each public collection with its route and optional response wrapper.
     *
     * @return array<string, array{string, string|null}>
     */
    public static function collections(): array
    {
        return [
            'payment systems' => ['exchange/payment-systems', null],
            'routes' => ['exchange/routes', null],
            'reviews' => ['reviews', null],
            'orders' => ['orders', null],
            'referrals' => ['partner/referrals', null],
            'partner exchanges' => ['partner/exchanges', null],
            'payouts' => ['partner/payouts', null],
            'webhook events' => ['webhooks/events', 'events'],
            'deliveries' => ['webhooks/deliveries', 'deliveries'],
        ];
    }

    /**
     * Calls each resource directly so signature changes are visible during static analysis.
     *
     * @param string $path
     * @param Exchanger $client
     * @param Page $query
     * @return Generator<int, Response<list<object>>, void, void>
     */
    private static function pages(string $path, Exchanger $client, Page $query): Generator
    {
        return match ($path) {
            'exchange/payment-systems' => $client->catalog->paymentSystemPages(2, $query),
            'exchange/routes' => $client->catalog->routePages(2, $query),
            'reviews' => $client->account->reviewPages(2, $query),
            'orders' => $client->history->pages(2, $query),
            'partner/referrals' => $client->partners->referralPages(2, $query),
            'partner/exchanges' => $client->partners->exchangePages(2, $query),
            'partner/payouts' => $client->payouts->pages(2, $query),
            'webhooks/events' => $client->notifications->eventPages(2, $query),
            'webhooks/deliveries' => $client->notifications->deliveryPages(2, $query),
            default => self::fail('Unknown collection path.'),
        };
    }

    /**
     * Signs requests with synthetic credentials and routes them only to the local mock.
     *
     * @param MockHandler $handler
     * @return Exchanger
     */
    private static function client(MockHandler $handler): Exchanger
    {
        return new Exchanger(
            new Configuration('https://exchange.example', new Credentials('1|test', 'synthetic-secret'), http: new HttpClient(['handler' => $handler])),
        );
    }

    /**
     * Supplies a terminal numbered page with the requested envelope shape.
     *
     * @param string|null $key
     * @param list<array<string, string>> $items
     * @return HttpResponse
     */
    private static function response(?string $key, array $items): HttpResponse
    {
        return new HttpResponse(200, [], json_encode([
            'state' => 0,
            'message' => 'OK',
            'result' => $key === null ? $items : [$key => $items],
            'meta' => [
                'request_id' => 'batch',
                'correlation_id' => 'batch',
                'timestamp' => '2026-12-31T11:00:00Z',
                'pagination' => [
                    'mode' => 'page', 'per_page' => 10, 'current_page' => 1, 'last_page' => 1,
                    'total' => 0, 'from' => null, 'to' => null, 'has_more' => false,
                ],
            ],
        ], JSON_THROW_ON_ERROR));
    }
}
