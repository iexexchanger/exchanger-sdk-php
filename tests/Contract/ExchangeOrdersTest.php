<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Api\Exchange\CreateOrderRequest;
use IEXExchanger\Sdk\Api\Exchange\ExchangeClient;
use IEXExchanger\Sdk\Api\Exchange\OrdersClient;
use IEXExchanger\Sdk\Api\Exchange\QuoteRequest;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Internal\Http\Executor;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use stdClass;

/**
 * Verifies exchange money, snapshot forwarding and durable order creation at the PSR boundary.
 */
final class ExchangeOrdersTest extends TestCase
{
    /**
     * Checks that replay uses the original request bytes and a new HMAC nonce.
     */
    public function testQuoteSnapshotAndOrderReplayPreserveTheWireContract(): void
    {
        $snapshot = [
            'version' => 'route-snapshot-v1',
            'route_id' => 7,
            'hash' => str_repeat('a', 64),
            'generated_at' => '2026-12-05T14:52:10.100000Z',
            'expires_at' => '2026-12-05T15:02:10.100000Z',
            'expiry_signature' => str_repeat('f', 64),
            'fingerprint' => (object) [],
            'future' => (object) ['field' => []],
        ];
        $rate = '1.234567890123456789';
        $give = '9007199254740993.00000001';
        $receive = '11119998979847158.11000000';
        $quote = [
            'route' => ['id' => 7, 'status' => 1, 'is_enabled' => true],
            'amounts' => ['give' => $give, 'receive' => $receive],
            'rate' => ['value' => $rate],
        ];
        $order = [
            'id' => 9,
            'public_id' => '00095555555511110000000',
            'tracking_id' => null,
            'status' => [
                'id' => 3,
                'key' => 'future_status',
                'name' => 'Pending',
                'is_final' => false,
                'is_payment_flow' => true,
                'is_problem' => false,
            ],
            'amounts' => ['give' => $give, 'receive' => $receive, 'rate' => '1 USD = 1.2345 USDT'],
        ];
        $history = [];
        $executor = $this->executor([
            $this->response(200, ['quote' => $quote, 'snapshot' => $snapshot]),
            $this->response(201, ['order' => $order]),
            $this->response(200, ['order' => $order]),
        ], $history);
        $price = new QuoteRequest(amount: $give, routeId: 7, checkboxAgreements: ['policy' => false]);
        $quoted = (new ExchangeClient($executor))->quote($price)->result;
        self::assertSame($rate, $quoted->quote->rate);
        self::assertSame($receive, $quoted->quote->receive);
        $copy = $quoted->snapshot->toPayload();
        $copy->generated_at = 'altered';
        $copy->future = null;

        $input = new CreateOrderRequest(quote: $price, snapshot: $quoted->snapshot, userFields: []);
        $bytes = $input->toJson();
        $client = new OrdersClient($executor);
        $created = $client->create($input, 'create-order-example');
        $replayed = $client->create($bytes, 'create-order-example');

        self::assertSame(201, $created->metadata->httpStatus);
        self::assertSame(200, $replayed->metadata->httpStatus);
        self::assertSame($created->result->publicId, $replayed->result->publicId);
        self::assertSame($receive, $replayed->result->receive);
        self::assertSame('1 USD = 1.2345 USDT', $replayed->result->rate);
        self::assertSame('future_status', $replayed->result->status->key);
        self::assertSame($bytes, (string) $history[1]->getBody());
        self::assertSame($bytes, (string) $history[2]->getBody());
        self::assertSame('create-order-example', $history[1]->getHeaderLine('Idempotency-Key'));
        self::assertSame('create-order-example', $history[2]->getHeaderLine('Idempotency-Key'));
        self::assertNotSame($history[1]->getHeaderLine('X-Api-Nonce'), $history[2]->getHeaderLine('X-Api-Nonce'));

        $payload = json_decode($bytes, false, 512, JSON_THROW_ON_ERROR);
        self::assertInstanceOf(stdClass::class, $payload);
        self::assertEquals((object) $snapshot, $payload->snapshot);
        self::assertEquals((object) [], $payload->user_fields);
        self::assertEquals((object) ['policy' => false], $payload->checkbox_agreements);
    }

    /**
     * Checks that preparation has no JSON body and reading validates checkout details.
     */
    public function testPaymentPreparationUsesAnEmptyBodyAndReadingValidatesDetails(): void
    {
        $instructions = [
            'tracking_id' => 'sample-order',
            'status' => 'ready',
            'mode' => 'checkout',
            'payment_expires_at' => null,
            'amount' => '10.00000000',
            'currency' => 'USD',
            'network' => null,
            'details' => null,
        ];
        $history = [];
        $client = new OrdersClient($this->executor([
            $this->response(200, ['payment_instructions' => $instructions]),
            $this->response(200, ['payment_instructions' => array_replace($instructions, [
                'details' => (object) ['checkout_url' => 123],
            ])]),
        ], $history));

        $prepared = $client->preparePaymentInstructions('sample-order');
        self::assertNull($prepared->result->details);
        self::assertSame('', (string) $history[0]->getBody());
        self::assertSame('POST', $history[0]->getMethod());

        $this->expectException(ProtocolException::class);
        $client->paymentInstructions('sample-order');
    }

    /**
     * Creates an isolated transport and captures the exact requests sent by the SDK.
     *
     * @param list<HttpResponse> $responses
     * @param list<RequestInterface> $history
     * @return Executor
     */
    private function executor(array $responses, array &$history): Executor
    {
        $handler = HandlerStack::create(new MockHandler($responses));
        $handler->push(Middleware::mapRequest(static function (RequestInterface $request) use (&$history): RequestInterface {
            $history[] = $request;

            return $request;
        }));
        $factory = new HttpFactory();

        return new Executor(
            new Config('https://exchanger.example', new Credentials('7|synthetic-token', 'synthetic-secret')),
            new HttpClient(['handler' => $handler]),
            $factory,
            $factory,
        );
    }

    /**
     * Wraps a synthetic endpoint result with realistic trace metadata.
     *
     * @param int $status
     * @param array<string, mixed> $result
     * @return HttpResponse
     */
    private function response(int $status, array $result): HttpResponse
    {
        return new HttpResponse($status, ['Content-Type' => 'application/json'], json_encode([
            'state' => 0,
            'message' => 'OK',
            'result' => $result,
            'meta' => [
                'request_id' => 'sdk-exchange-request',
                'correlation_id' => 'sdk-exchange-workflow',
                'timestamp' => '2026-12-05T14:52:10+04:00',
            ],
        ], JSON_THROW_ON_ERROR));
    }
}
