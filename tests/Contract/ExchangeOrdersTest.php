<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Input\NewOrder;
use IEXExchanger\Sdk\Input\Quote;
use IEXExchanger\Sdk\Input\Route;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use stdClass;

/**
 * Verifies exchange money, snapshot forwarding and durable order creation at the Guzzle boundary.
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
            'form_revision' => str_repeat('c', 64),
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
            'rate' => ['value' => $rate, 'modes' => (object) []],
            'selector_fees' => ['mode' => 'single', 'options' => []],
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
        $price = new Quote(amount: $give, route: Route::id(7), checkboxAgreements: ['policy' => false]);
        $quoted = $executor->exchange->quote($price)->data;
        self::assertSame($rate, $quoted->quote->rate->value);
        self::assertSame($receive, $quoted->quote->amounts->receive);
        self::assertSame(str_repeat('c', 64), $quoted->snapshot->formRevision);
        $copy = $quoted->snapshot->raw;
        $copy->generated_at = 'altered';
        $copy->future = null;

        $input = new NewOrder(quote: $price, snapshot: $quoted->snapshot, userFields: []);
        $bytes = $input->json();
        $client = $executor->exchange;
        $created = $client->submit($input, 'create-order-example');
        $replayed = $client->submit($bytes, 'create-order-example');

        self::assertSame(201, $created->meta->httpStatus);
        self::assertSame(200, $replayed->meta->httpStatus);
        self::assertSame($created->data->publicId, $replayed->data->publicId);
        self::assertSame($receive, $replayed->data->amounts->receive);
        self::assertSame('1 USD = 1.2345 USDT', $replayed->data->amounts->rate);
        self::assertSame('future_status', $replayed->data->status->key);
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
        $client = $this->executor([
            $this->response(200, ['payment_instructions' => $instructions]),
            $this->response(200, ['payment_instructions' => array_replace($instructions, [
                'details' => (object) ['checkout_url' => 123],
            ])]),
        ], $history)->payments;

        $prepared = $client->prepare('sample-order');
        self::assertNull($prepared->data->details);
        self::assertSame('', (string) $history[0]->getBody());
        self::assertSame('POST', $history[0]->getMethod());

        $this->expectException(ProtocolException::class);
        $client->instructions('sample-order');
    }

    /**
     * Creates an isolated transport and captures the exact requests sent by the SDK.
     *
     * @param list<HttpResponse> $responses
     * @param list<RequestInterface> $history
     * @return Exchanger
     */
    private function executor(array $responses, array &$history): Exchanger
    {
        $handler = HandlerStack::create(new MockHandler($responses));
        $handler->push(Middleware::mapRequest(static function (RequestInterface $request) use (&$history): RequestInterface {
            $history[] = $request;

            return $request;
        }));
        return new Exchanger(new Configuration(
            'https://exchanger.example',
            new Credentials('7|synthetic-token', 'synthetic-secret'),
            http: new HttpClient(['handler' => $handler]),
        ));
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
