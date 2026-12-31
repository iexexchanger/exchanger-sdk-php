<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exception\ApiException;
use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Page;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SensitiveParameter;
use IEXExchanger\Sdk\Upload;

/**
 * Exercises boundaries shared by resource methods, body encoding and decoding.
 * The Guzzle queue makes unexpected attempts visible without external requests.
 */
final class ResourceSafetyTest extends TestCase
{
    private const string CANARY = 'private-value-canary';

    /**
     * Local input failures must precede transport, including for caller-saved JSON.
     * An empty Guzzle queue would fail any accidental HTTP dispatch.
     *
     * @param callable(Exchanger): mixed $operation
     */
    #[DataProvider('invalidInputs')]
    public function testRejectedInputNeverReachesGuzzle(callable $operation): void
    {
        $mock = new MockHandler();
        $client = self::client($mock);

        try {
            $operation($client);
            self::fail('Malformed request was accepted.');
        } catch (InputException $error) {
            self::assertNull($mock->getLastRequest());
            self::assertStringNotContainsString(self::CANARY, $error->getMessage());
        }
    }

    /**
     * Exercises malformed selectors, body types, precision, budgets and keys.
     * All writes use synthetic identifiers and a deliberately small size limit.
     *
     * @return iterable<string, array{callable(Exchanger): mixed}>
     */
    public static function invalidInputs(): iterable
    {
        $quote = new Input\Quote('0.001000', Input\Route::id(10));
        yield 'float in saved quote' => [static fn (Exchanger $client) => $client->exchange->quote('{"amount":1.20,"route_id":1}')];
        yield 'exponent in saved order' => [static fn (Exchanger $client) => $client->exchange->submit('{"amount":"1e3"}', 'order-replay')];
        yield 'oversize JSON' => [static fn (Exchanger $client) => $client->exchange->preflight(new Input\NewOrder($quote, fieldsIn: ['text' => str_repeat('x', 513)]))];
        yield 'long sending code' => [static fn () => Input\Route::pair(str_repeat('x', 65), 'USD')];
        yield 'long receiving code' => [static fn () => Input\Route::pair('USD', str_repeat('x', 65))];
        yield 'long source account' => [static fn () => new Input\NewOrder($quote, incomeAccount: str_repeat('x', 256))];
        yield 'long destination account' => [static fn () => new Input\NewOrder($quote, outcomeAccount: str_repeat('x', 256))];
        yield 'non-boolean typed agreement' => [static fn () => (new \ReflectionClass(Input\Quote::class))->newInstanceArgs([
            'amount' => '10', 'route' => Input\Route::id(1), 'checkboxAgreements' => ['terms' => 1],
        ])];
        foreach ([
            'sending code' => ['from' => str_repeat('x', 65), 'to' => 'USD'],
            'receiving code' => ['to' => str_repeat('x', 65), 'from' => 'USD'],
            'city type' => ['city_id' => '1'],
            'city value' => ['city_id' => 0],
            'card flag' => ['card_verification_required' => 1],
            'agreements list' => ['checkbox_agreements' => []],
            'agreements null' => ['checkbox_agreements' => null],
            'agreement value' => ['checkbox_agreements' => ['terms' => 1]],
            'promotion type' => ['promo_code' => 1],
            'promotion size' => ['promo_code' => str_repeat('x', 65)],
        ] as $label => $fields) {
            $fields += isset($fields['from']) ? [] : ['route_id' => 1];
            $saved = json_encode(['amount' => '1'] + $fields, JSON_THROW_ON_ERROR);
            yield 'invalid saved quote '.$label => [static fn (Exchanger $client) => $client->exchange->quote($saved)];
        }
        foreach ([
            'country' => 'USA', 'device_type' => str_repeat('x', 33), 'income_account' => str_repeat('x', 256),
            'outcome_account' => str_repeat('x', 256), 'fields_in' => [], 'fields_out' => true,
            'direction_fields' => 'text', 'user_fields' => 1, 'extra_out' => [true],
        ] as $field => $value) {
            $saved = json_encode(['route_id' => 1, 'amount' => '1', $field => $value], JSON_THROW_ON_ERROR);
            yield 'invalid saved order '.$field => [static fn (Exchanger $client) => $client->exchange->submit($saved, 'order-replay')];
        }
        yield 'empty order key' => [static fn (Exchanger $client) => $client->exchange->submit(new Input\NewOrder($quote), '')];
        yield 'invalid saved payout' => [static fn (Exchanger $client) => $client->payouts->request('{"wallet":"destination","amount":0.12,"currency_id":1}', 'payout-replay')];
        yield 'mistyped payout amount' => [static fn (Exchanger $client) => $client->payouts->request('{"wallet":"destination","amout":"1.00","currency_id":1}', 'payout-replay')];
        yield 'duplicate amount selects full balance' => [static fn (Exchanger $client) => $client->payouts->request('{"wallet":"destination","amount":"1.00","\u0061mount":null,"currency_id":1}', 'payout-replay')];
        yield 'ambiguous saved destination' => [static fn (Exchanger $client) => $client->payouts->preview('{"currency_id":1,"wallet":"first","wallet":"second"}')];
        yield 'duplicate order amount' => [static fn (Exchanger $client) => $client->exchange->submit('{"route_id":1,"amount":"1","amount":"10"}', 'order-replay')];
        yield 'duplicate nested form value' => [static fn (Exchanger $client) => $client->exchange->preflight('{"route_id":1,"amount":"1","user_fields":{"items":[{"code":"007","c\u006fde":"001"}]}}')];
        yield 'snapshot belongs to another route' => [static fn (Exchanger $client) => $client->exchange->preflight('{"route_id":1,"amount":"1","snapshot":{"route_id":2}}')];
        foreach ([
            'direction_id', 'income_payment_system', 'outcome_payment_system', 'from_code', 'to_code',
            'income_amount', 'selected_fee_type', 'selector_fees', 'checkbox_fees', 'Amount', 'unknown',
        ] as $field) {
            $saved = json_encode(['amount' => '1.00', 'route_id' => 1, $field => null], JSON_THROW_ON_ERROR);
            yield 'unexpected quote key '.$field => [static fn (Exchanger $client) => $client->exchange->quote($saved)];
            yield 'unexpected order key '.$field => [static fn (Exchanger $client) => $client->exchange->submit($saved, 'order-replay')];
        }
        foreach (['email', 'receive_amount', 'from_requisite', 'to_requisite', 'income_code'] as $field) {
            $saved = json_encode([
                'amount' => '1.00', 'route_id' => 1, 'outcome_amount' => '1.00',
                'income_account' => self::CANARY, 'outcome_account' => self::CANARY, $field => self::CANARY,
            ], JSON_THROW_ON_ERROR);
            yield 'unexpected order key '.$field => [static fn (Exchanger $client) => $client->exchange->preflight($saved)];
        }
        yield 'order field in a quote' => [static fn (Exchanger $client) => $client->exchange->quote('{"amount":"1","route_id":1,"user_fields":{}}')];
        yield 'ambiguous route' => [static fn (Exchanger $client) => $client->exchange->quote('{"amount":"1","route_id":1,"from":"USD","to":"EUR"}')];
        yield 'missing currency' => [static fn (Exchanger $client) => $client->exchange->submit('{"amount":"1","from_currency_id":2}', 'order-replay')];
        yield 'ambiguous currency' => [static fn (Exchanger $client) => $client->exchange->preflight('{"amount":"1","from":"USD","from_currency_id":2,"to":"EUR"}')];
        yield 'absent selector' => [static fn (Exchanger $client) => $client->exchange->preflight('{"amount":"1","snapshot":{"route_id":1}}')];
        foreach (['0', '1', '"0"', '"1"', '"Fixed"', '"floating "'] as $mode) {
            $saved = '{"route_id":1,"amount":"1","type_rate":'.$mode.'}';
            yield 'unsupported rate in quote '.$mode => [static fn (Exchanger $client) => $client->exchange->quote($saved)];
            yield 'unsupported rate in preflight '.$mode => [static fn (Exchanger $client) => $client->exchange->preflight($saved)];
            yield 'unsupported rate in simulation '.$mode => [static fn (Exchanger $client) => $client->exchange->simulate($saved)];
            yield 'unsupported rate in order '.$mode => [static fn (Exchanger $client) => $client->exchange->submit($saved, 'order-replay')];
        }
        yield 'saved rate out of range' => [static fn (Exchanger $client) => $client->exchange->quote('{"amount":"1","route_id":1,"type_rate":2}')];
        yield 'saved boolean rate' => [static fn (Exchanger $client) => $client->exchange->simulate('{"amount":"1","route_id":1,"type_rate":true}')];
        yield 'fee object in a quote' => [static fn (Exchanger $client) => $client->exchange->quote('{"amount":"1","route_id":1,"selected_fees":{"0":{"id":7}}}')];
        yield 'null fee list' => [static fn (Exchanger $client) => $client->exchange->quote('{"amount":"1","route_id":1,"selected_fees":null}')];
        yield 'fee map in an order' => [static fn (Exchanger $client) => $client->exchange->submit('{"amount":"1","route_id":1,"selected_fees":{"fee":7}}', 'order-replay')];
        yield 'saved fee without ID' => [static fn (Exchanger $client) => $client->exchange->preflight('{"amount":"1","route_id":1,"selected_fees":[{"scope":"common"}]}')];
        yield 'saved fee without object' => [static fn (Exchanger $client) => $client->exchange->quote('{"amount":"1","route_id":1,"selected_fees":[7]}')];
        yield 'zero fee identifier' => [static fn (Exchanger $client) => $client->exchange->quote('{"amount":"1","route_id":1,"selected_fees":[{"id":0}]}')];
        yield 'unknown field in fee' => [static fn (Exchanger $client) => $client->exchange->quote('{"amount":"1","route_id":1,"selected_fees":[{"id":7,"selected_fee_type":"common"}]}')];
        yield 'saved invalid fee scope' => [static fn (Exchanger $client) => $client->exchange->submit('{"amount":"1","route_id":1,"selected_fees":[{"id":1,"scope":"route"}]}', 'order-replay')];
        foreach ([
            'unknown method' => ['method' => 'other'],
            'extra agreement field' => ['method' => 'agreement', 'office_id' => null],
            'office address' => ['method' => 'office', 'office_id' => 7, 'address' => self::CANARY],
            'missing office' => ['method' => 'office'],
            'invalid office' => ['method' => 'office', 'office_id' => 0],
            'courier office' => ['method' => 'courier', 'address' => self::CANARY, 'office_id' => 7],
            'blank courier address' => ['method' => 'courier', 'address' => ' '],
            'non-string courier address' => ['method' => 'courier', 'address' => 1],
        ] as $problem => $handover) {
            $saved = json_encode(['amount' => '1.00', 'route_id' => 1, 'handover' => $handover], JSON_THROW_ON_ERROR);
            yield 'handover '.$problem => [static fn (Exchanger $client) => $client->exchange->submit($saved, 'order-replay')];
        }
        $fees = array_map(static fn (int $id): Input\Fee => new Input\Fee($id), range(1, 129));
        $savedFees = json_encode([
            'amount' => '1', 'route_id' => 1,
            'selected_fees' => array_map(static fn (Input\Fee $fee): array => $fee->fields(), $fees),
        ], JSON_THROW_ON_ERROR);
        yield 'excessive typed fees' => [static fn () => new Input\Quote('1', Input\Route::id(1), selectedFees: $fees)];
        yield 'excessive saved quote fees' => [static fn () => Input\Quote::prepare($savedFees, 16_384)];
        yield 'excessive saved order fees' => [static fn () => Input\NewOrder::prepare($savedFees, 16_384)];
        foreach (['sparse' => [1 => new Input\Fee(1)], 'unexpected element in' => [['id' => 1]]] as $label => $invalidFees) {
            yield $label.' typed fees' => [static fn () => (new \ReflectionClass(Input\Quote::class))->newInstanceArgs([
                'amount' => '10', 'route' => Input\Route::id(1), 'selectedFees' => $invalidFees,
            ])];
        }
        yield 'unsupported fee scope' => [static fn () => new Input\Fee(7, 'route')];
        yield 'invisible form key' => [static fn () => new Input\NewOrder($quote, fieldsOut: ["\0hidden" => 'destination'])->json()];
        yield 'amount precision' => [static fn () => new Input\Payout(1, 'destination', '0.0000000000000000001')];
        yield 'zero amount' => [static fn () => new Input\Quote('000.000', Input\Route::id(1))];
        yield 'invalid file group' => [static fn (Exchanger $client) => $client->files->attachField(1, self::CANARY, 1, new Upload('proof.png', 'file', 'image/png'))];
        yield 'invalid review scores' => [static fn () => new Input\Review(self::CANARY, 'text', trackingId: 'id', rating: 6)];
        yield 'ambiguous review' => [static fn () => new Input\Review(self::CANARY, 'text', orderId: 1, trackingId: 'id')];
        yield 'missing checkout context' => [static fn (Exchanger $client) => $client->verification->requirements()];
        yield 'order and route' => [static fn (Exchanger $client) => $client->verification->requirements(order: '15', routeId: 7)];
        yield 'order and partial pair' => [static fn (Exchanger $client) => $client->verification->requirements(order: '15', incomePaymentSystem: 1)];
        yield 'order and payment pair' => [static fn (Exchanger $client) => $client->verification->requirements(order: '15', incomePaymentSystem: 1, outcomePaymentSystem: 2)];
        yield 'route and partial pair' => [static fn (Exchanger $client) => $client->verification->requirements(routeId: 7, outcomePaymentSystem: 2)];
        yield 'route and payment pair' => [static fn (Exchanger $client) => $client->verification->requirements(routeId: 7, incomePaymentSystem: 1, outcomePaymentSystem: 2)];
        yield 'empty identity sections' => [static fn () => new Input\Identity(fields: [], fileIntentsByField: [])];
        yield 'missing receiving system' => [static fn (Exchanger $client) => $client->verification->requirements(incomePaymentSystem: 1)];
        yield 'missing sending system' => [static fn (Exchanger $client) => $client->verification->requirements(outcomePaymentSystem: 2)];
        yield 'blank order' => [static fn (Exchanger $client) => $client->verification->requirements(' ')];
        yield 'zero order' => [static fn (Exchanger $client) => $client->verification->requirements('0')];
        yield 'oversized order' => [static fn (Exchanger $client) => $client->verification->requirements(str_repeat('x', 129))];
        yield 'no verification' => [static fn () => new Input\Verification()];
        $uuid = self::pendingIntent()['uuid'];
        yield 'standalone card without context' => [static fn (Exchanger $client) => $client->verification->submitCard(new Input\Card(self::CANARY, $uuid))];
        yield 'standalone card blank order' => [static fn (Exchanger $client) => $client->verification->submitCard(new Input\Card(self::CANARY, $uuid, order: ' '))];
        yield 'long card order' => [static fn () => new Input\Card(self::CANARY, $uuid, order: str_repeat('x', 129))];
        yield 'long card number' => [static fn () => new Input\Card(str_repeat('x', 256), $uuid)];
        yield 'long card name' => [static fn () => new Input\Card(self::CANARY, $uuid, name: str_repeat('x', 256))];
        yield 'order intent without resource id' => [static fn () => new Input\Intent('card_verification', resourceType: 'order')];
        yield 'order intent with empty resource id' => [static fn () => new Input\Intent('identity_verification', resourceType: 'order', resourceId: '')];
        yield 'order intent with blank resource id' => [static fn () => new Input\Intent('card_verification', resourceType: " order\t", resourceId: " \t")];
        yield 'small upload limit' => [static fn () => new Input\Intent('card_verification', maxBytes: 1023)];
        yield 'long resource type' => [static fn () => new Input\Intent('card_verification', resourceType: str_repeat('x', 65))];
        yield 'long resource id' => [static fn () => new Input\Intent('card_verification', resourceId: str_repeat('x', 129))];
        yield 'long field key' => [static fn () => new Input\Intent('card_verification', fieldKey: str_repeat('x', 129))];
        yield 'long extension' => [static fn () => new Input\Intent('card_verification', allowedExtensions: [str_repeat('x', 17)])];
        yield 'empty subscription change' => [static fn () => new Input\ChangeSubscription()];
        yield 'reused photo' => [static fn () => new Input\Card(self::CANARY, $uuid, additionalFileIntents: [strtoupper($uuid)])];
        yield 'reused identity document' => [static fn () => new Input\Identity(fileIntentsByField: ['id' => [$uuid, strtoupper($uuid)]])];
        yield 'same upload in two fields' => [static fn () => new Input\Identity(fileIntentsByField: ['front' => [$uuid], 'back' => [$uuid]])];
        yield 'numeric identity lookup' => [static fn (Exchanger $client) => $client->verification->identity('00015')];
        yield 'numeric identity actions' => [static fn (Exchanger $client) => $client->verification->identityActions('15')];
        yield 'blank identity reference' => [static fn (Exchanger $client) => $client->verification->identity(' ')];
        foreach (['numeric' => '15', 'malformed' => self::CANARY] as $kind => $invalid) {
            yield $kind.' upload lookup' => [static fn (Exchanger $client) => $client->files->status($invalid)];
            yield $kind.' upload commit' => [static fn (Exchanger $client) => $client->files->commit($invalid, new Upload('card.jpg', 'fixture'))];
            yield $kind.' main photo' => [static fn (Exchanger $client) => $client->verification->submitCard(new Input\Card(self::CANARY, $invalid))];
            yield $kind.' additional photo' => [static fn (Exchanger $client) => $client->verification->submit(
                'order',
                new Input\Verification(card: new Input\Card(self::CANARY, $uuid, additionalFileIntents: [$invalid])),
            )];
            yield $kind.' identity document' => [static fn (Exchanger $client) => $client->verification->submitIdentity(
                new Input\Identity(fileIntentsByField: ['id' => [$invalid]]),
            )];
        }
        yield 'wide form' => [static fn () => new Input\NewOrder($quote, fieldsIn: array_fill(0, 50_001, null))];
        yield 'cursor with page number' => [static fn () => new Page(page: 1, cursorMode: true)];
        yield 'empty cursor' => [static fn () => Page::cursor('')];
        yield 'excessive page size' => [static fn () => new Page(perPage: 101)];
        yield 'conflicting status' => [static fn () => new Page(filter: ['status' => ['paid'], 'status_id' => 1])];
        yield 'receipts page limit' => [static fn (Exchanger $client) => $client->payments->receipts('fixture', limit: 101)];
        yield 'missing selector' => [static fn (Exchanger $client) => $client->catalog->route(0)];
        yield 'oversized path' => [static fn (Exchanger $client) => $client->orders->summary(str_repeat('x', 4_097))];
        yield 'non-HTTPS webhook' => [static fn () => new Input\Subscription('name', 'http://example.test', ['api.test'])];
        yield 'non-HTTPS webhook update' => [static fn () => new Input\ChangeSubscription(url: 'http://example.test')];
        $destination = 'https://example.test/';
        $events = ['api.test'];
        $longUrl = $destination.str_repeat('x', 501 - strlen($destination));
        $longName = str_repeat('Ж', 81);
        yield 'webhook name limit' => [static fn () => new Input\Subscription($longName, $destination, $events)];
        yield 'webhook update name limit' => [static fn () => new Input\ChangeSubscription(name: $longName)];
        yield 'webhook URL limit' => [static fn () => new Input\Subscription('name', $longUrl, $events)];
        yield 'webhook update URL limit' => [static fn () => new Input\ChangeSubscription(url: $longUrl)];
        yield 'webhook exact HTTPS prefix' => [static fn () => new Input\Subscription('name', 'HTTPS://example.test/', $events)];
        foreach (['status' => 'inactive', 'payloadVersion' => 'v1'] as $field => $value) {
            yield 'webhook update '.$field => [
                static fn () => (new \ReflectionClass(Input\ChangeSubscription::class))->newInstanceArgs([$field => $value]),
            ];
        }
        foreach ([
            'event count' => array_fill(0, 51, 'api.test'),
            'event length' => ['api.test', str_repeat('Ж', 121)],
            'blank event' => [' '],
        ] as $case => $selection) {
            yield 'webhook '.$case => [static fn () => new Input\Subscription('name', $destination, $selection)];
            yield 'webhook update '.$case => [static fn () => new Input\ChangeSubscription(events: $selection)];
        }
        yield 'webhook empty event list' => [static fn () => Input\Subscription::events([])];
        yield 'webhook get identifier' => [static fn (Exchanger $client) => $client->subscriptions->get('42')];
        yield 'webhook update identifier' => [static fn (Exchanger $client) => $client->subscriptions->update('42', new Input\ChangeSubscription(status: 'paused'))];
        yield 'webhook delete identifier' => [static fn (Exchanger $client) => $client->subscriptions->unsubscribe('42')];
        yield 'webhook rotation identifier' => [static fn (Exchanger $client) => $client->subscriptions->rotateSecret('42')];
        yield 'webhook test identifier' => [static fn (Exchanger $client) => $client->subscriptions->test(new Input\TestNotification('42'))];
        yield 'webhook empty test identifier' => [static fn () => new Input\TestNotification('')];
        yield 'webhook empty sample event' => [static fn () => new Input\TestNotification(eventType: ' ')];
        yield 'webhook event identifier' => [static fn (Exchanger $client) => $client->notifications->event('42')];
        yield 'webhook delivery identifier' => [static fn (Exchanger $client) => $client->notifications->delivery('42')];
        yield 'webhook retry identifier' => [static fn (Exchanger $client) => $client->notifications->retry('42')];
        foreach (['endpoint_id', 'event_id'] as $field) {
            foreach (['numeric' => 42, 'text' => '42', 'list' => [$uuid]] as $case => $value) {
                yield 'webhook '.$case.' '.$field.' filter' => [
                    static fn (Exchanger $client) => $client->notifications->deliveries(new Page(filter: [$field => $value])),
                ];
            }
        }
        yield 'nonpositive maximum' => [static fn (Exchanger $client) => iterator_to_array($client->catalog->routePages(-1))];
    }

    /**
     * Sends an intentionally formatted object through each financial write.
     * The server rejection is synthetic and allows comparison of the exact wire bytes
     * without manufacturing a successful order or withdrawal.
     */
    public function testSavedFinancialPayloadsReachGuzzleWithoutNormalization(): void
    {
        $rejection = json_encode([
            'state' => 1,
            'code' => 422,
            'message' => 'Synthetic rejection',
            'error' => ['code' => 'example', 'details' => null],
            'meta' => [
                'request_id' => 'request-id',
                'correlation_id' => 'correlation-id',
                'timestamp' => '2026-12-31T08:15:00Z',
            ],
        ], JSON_THROW_ON_ERROR);
        $mock = new MockHandler();
        $client = self::client($mock);
        $orders = ' { "route_id": 4, "amount":"123.4500", "user_fields": {"email":"\\/","items":[{"code":"a:b"},{"code":"b:c"}]},'
            .' "extra_out":{"enabled":false}, "snapshot":{"route_id":4,"selector_fees":{}}, "fields_out":{"receive_amount":"00"} }'."\n";
        $withdrawal = ' { "wallet" : "destination", "currency_id": 2, "amount":"1.0000100" } ';

        foreach ([$orders, $withdrawal] as $index => $bytes) {
            $mock->append(new Response(422, [], $rejection));
            $key = 'replay-contract-'.$index;
            try {
                if ($index === 0) {
                    $client->exchange->submit($bytes, $key);
                } else {
                    $client->payouts->request($bytes, $key);
                }
                self::fail('The API rejection was lost.');
            } catch (ApiException $error) {
                self::assertSame('example', $error->errorCode);
            }
            $request = $mock->getLastRequest();
            self::assertNotNull($request);
            self::assertSame($bytes, (string) $request->getBody());
            self::assertSame($key, $request->getHeaderLine('Idempotency-Key'));
        }

        foreach (['"fixed"', '"floating"', 'null'] as $rate) {
            $bytes = ' {"amount":"001.00", "from":"USD", "to_currency_id":12, "type_rate":'.$rate
                .', "selected_fees":[{"id":7,"scope":"common"}], "checkbox_agreements":{"email":false}} ';
            $mock->append(new Response(422, [], $rejection));
            try {
                $client->exchange->quote($bytes);
                self::fail('The quote rejection was lost.');
            } catch (ApiException $error) {
                self::assertSame('example', $error->errorCode);
            }
            self::assertSame($bytes, (string) $mock->getLastRequest()?->getBody());
        }

        foreach (['{"method":"agreement"}', '{"method":"office", "office_id":7}', '{"address":"Front door", "method":"courier"}'] as $handover) {
            $bytes = ' {"amount":"10.00", "route_id":1, "handover":'.$handover.'} ';
            $mock->append(new Response(422, [], $rejection));
            try {
                $client->exchange->preflight($bytes);
                self::fail('The handover rejection was lost.');
            } catch (ApiException $error) {
                self::assertSame('example', $error->errorCode);
            }
            self::assertSame($bytes, (string) $mock->getLastRequest()?->getBody());
        }
    }

    /**
     * A missing required field or wrong primitive type must fail the whole response.
     * Trace metadata is useful to the caller, while the rejected object stays private.
     *
     * @param array<string, mixed> $result
     * @param callable(Exchanger): mixed $read
     */
    #[DataProvider('badResponses')]
    public function testMalformedRecordHasSanitizedFailure(array $result, callable $read): void
    {
        $mock = new MockHandler([self::envelope($result)]);
        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            $read(self::client($mock));
            self::fail('Expected the response decoder to reject the payload.');
        } catch (ProtocolException $error) {
            self::assertSame('req-test', $error->meta?->requestId);
            self::assertStringNotContainsString(self::CANARY, $error->getMessage());
            // Test runner frames retain the original data-provider arguments.
            $frames = array_filter($error->getTrace(), static function (array $frame): bool {
                $class = $frame['class'] ?? '';

                return str_starts_with($class, 'IEXExchanger\\Sdk\\')
                    && !str_starts_with($class, 'IEXExchanger\\Sdk\\Tests\\');
            });
            self::assertNotEmpty($frames);
            self::assertStringNotContainsString(self::CANARY, print_r($frames, true));
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * All 128 selected fees must survive both calculation and submission.
     * Keep the request budget above the list size to isolate the item limit.
     *
     * @return void
     */
    public function testFeeLimitIsInclusiveForTypedAndSavedRequests(): void
    {
        $fees = array_map(static fn (int $id): Input\Fee => new Input\Fee($id), range(1, 128));
        $quote = new Input\Quote('1.00', Input\Route::id(1), selectedFees: $fees);
        $order = new Input\NewOrder($quote, incomeAccount: 'source');
        $quoteBytes = ' '.$quote->json().' ';
        $orderBytes = ' '.$order->json().' ';
        $selected = $order->fields()['selected_fees'];
        self::assertIsArray($selected);
        self::assertCount(128, $selected);
        self::assertSame(['id' => 128], $selected[127]);
        self::assertSame($quoteBytes, Input\Quote::prepare($quoteBytes, 16_384)['json']);
        self::assertSame($orderBytes, Input\NewOrder::prepare($orderBytes, 16_384)['json']);
    }

    /**
     * Order checks use trimmed values only for validation. The caller's
     * original references must survive serialization for signing.
     *
     * @return void
     */
    public function testOrderIntentPreservesReferencesAndOtherResourceTypes(): void
    {
        $intent = new Input\Intent('card_verification', resourceType: ' order ', resourceId: ' 0012 ');
        self::assertSame(' order ', $intent->fields()['resource_type']);
        self::assertSame(' 0012 ', $intent->fields()['resource_id']);

        $other = new Input\Intent('identity_verification', resourceType: 'ORDER');
        self::assertArrayNotHasKey('resource_id', $other->fields());
    }

    /**
     * Counts characters independently of their signed UTF-8 byte length.
     * Saved requests keep explicit nulls and the original JSON spacing.
     *
     * @return void
     */
    public function testExchangeAndUploadBoundariesPreserveValidInputs(): void
    {
        $code = str_repeat('Ж', 64);
        $account = str_repeat('Ж', 255);
        $quote = new Input\Quote('1.00', Input\Route::pair($code, 7), promoCode: $code);
        $order = new Input\NewOrder($quote, $account, $account, deviceType: str_repeat('Ж', 32));
        self::assertSame($order->json(), Input\NewOrder::prepare($order->json(), 8_192)['json']);
        self::assertSame($quote->json(), Input\Quote::prepare($quote->json(), 8_192)['json']);
        $bytes = ' { "route_id": 1, "amount": "1.00", "city_id": null, "type_rate": null, "promo_code": null,'
            .' "card_verification_required": null, "country": null, "income_account": null, "outcome_account": null,'
            .' "fields_in": null, "fields_out": null, "user_fields": null, "direction_fields": null, "extra_out": null,'
            .' "outcome_amount": null, "device_type": null, "handover": null, "snapshot": null } ';
        self::assertSame($bytes, Input\NewOrder::prepare($bytes, 512)['json']);
        $intent = new Input\Intent('card_verification', $code, $code.$code, $code.$code, [str_repeat('Ж', 16)], 1024);
        self::assertSame(1024, $intent->fields()['max_bytes']);
    }

    /**
     * Pairs each malformed object with its real resource entry point.
     * Nullable fields still require a key whenever the wire contract says so.
     *
     * @return iterable<string, array{array<string, mixed>, callable(Exchanger): mixed}>
     */
    public static function badResponses(): iterable
    {
        $route = ['id' => 2, 'status' => 1, 'is_enabled' => true];
        $snapshot = [
            'version' => 'route-snapshot-v1', 'route_id' => 2, 'hash' => str_repeat('a', 64),
            'expiry_signature' => str_repeat('f', 64),
            'generated_at' => '2026-12-31T08:15:00Z', 'expires_at' => '2026-12-31T08:30:00Z',
        ];
        $pricing = [
            'quote' => [
                'route' => $route,
                'amounts' => ['give' => '10', 'receive' => '8'],
                'rate' => ['value' => '0.8', 'modes' => (object) []],
                'selector_fees' => ['mode' => 'single', 'options' => []],
            ],
            'snapshot' => $snapshot,
        ];
        $verification = ['required' => false, 'current' => ['key' => 'not_submitted', 'label' => '', 'is_final_approved' => false]];
        $identity = self::identityRecord();
        unset($identity['source']);
        yield 'identity missing manual source' => [
            ['verification' => $identity],
            static fn (Exchanger $client) => $client->verification->submitIdentity(new Input\Identity(['full_name' => 'Synthetic'])),
        ];
        yield 'wrong source in order identity' => [
            [
                'submitted' => ['identity' => ['source' => 'other'] + $identity],
                'requirements' => ['identity' => $verification, 'card' => $verification],
            ],
            static fn (Exchanger $client) => $client->verification->submit('order', new Input\Verification(identity: new Input\Identity(['full_name' => 'Synthetic']))),
        ];
        foreach ([null, ' ', '00001'] as $index => $invalid) {
            yield 'invalid public identity reference '.$index => [
                ['verification' => ['uuid' => $invalid] + self::identityRecord()],
                static fn (Exchanger $client) => $client->verification->identity('KYC-001'),
            ];
        }
        yield 'wrong identity reference' => [
            ['verification' => self::identityRecord()],
            static fn (Exchanger $client) => $client->verification->identity('KYC-002'),
        ];
        foreach (['verification_uuid' => 'KYC-002', 'verification_id' => 2] as $key => $value) {
            $mismatched = self::identityRecord();
            $mismatched['status'][$key] = $value;
            yield 'identity disagrees with status '.$key => [
                ['verification' => $mismatched],
                static fn (Exchanger $client) => $client->verification->submitIdentity(new Input\Identity(['full_name' => 'Synthetic'])),
            ];
        }
        $unbound = $identity['status'];
        unset($unbound['verification_uuid']);
        foreach (['wrong' => $identity['status'], 'missing' => $unbound] as $problem => $status) {
            yield $problem.' identity action reference' => [
                ['actions' => [
                    'status' => $status,
                    'allowed_actions' => ['wait_review' => ['allowed' => true], 'resubmit_after_reject' => ['allowed' => false]],
                ]],
                static fn (Exchanger $client) => $client->verification->identityActions('KYC-002'),
            ];
        }
        $contract = [
            'version' => 'operation-contract-v1', 'route' => $route, 'operation' => (object) [],
            'snapshot' => $snapshot, 'contract' => (object) [],
        ];
        $preflight = $pricing + [
            'allowed' => true, 'checks' => ['local' => 'passed', 'external' => 'deferred'],
            'missing_fields' => [], 'validation_errors' => [], 'validation_issues' => [],
            'operation_contract' => $contract, 'requirements' => ['identity' => $verification, 'card' => $verification],
        ];
        $payout = [
            'id' => 72, 'status' => 'pending', 'currency' => ['id' => 2, 'code' => 'USD'],
            'amount' => ['requested' => '10', 'base' => '12', 'base_currency' => 'USDT'],
            'wallet' => self::CANARY, 'created_at' => null,
        ];
        yield 'wrong catalog route' => [$route, static fn (Exchanger $client) => $client->catalog->route(1)];
        yield 'wrong resolved route' => [$contract, static fn (Exchanger $client) => $client->catalog->resolve(Input\Route::id(1))];
        yield 'empty operation contract version' => [
            ['version' => ' '] + $contract,
            static fn (Exchanger $client) => $client->catalog->resolve(Input\Route::id(2)),
        ];
        foreach (array_keys($contract) as $key) {
            $incomplete = $contract;
            unset($incomplete[$key]);
            yield 'route contract without '.$key => [$incomplete, static fn (Exchanger $client) => $client->catalog->resolve(Input\Route::id(2))];
        }
        yield 'mismatched snapshot in resolved pair' => [
            ['snapshot' => ['route_id' => 1] + $snapshot] + $contract,
            static fn (Exchanger $client) => $client->catalog->resolve(Input\Route::pair(1, 2)),
        ];
        yield 'partial contract in preflight' => [
            ['preflight' => ['operation_contract' => (object) []] + $preflight],
            static fn (Exchanger $client) => $client->exchange->preflight('{"route_id":2,"amount":"10"}'),
        ];
        $capabilities = [
            'version' => 'route-capabilities-v1', 'route_id' => 2, 'snapshot' => $snapshot,
            'actions' => (object) [], 'endpoints' => (object) [],
            'status' => (object) [], 'amounts' => (object) [], 'fields' => [],
            'rate' => ['selector_fees' => ['mode' => 'single', 'title' => null, 'text' => null, 'options' => []]],
        ];
        foreach (['status', 'amounts', 'rate', 'fields'] as $key) {
            $incomplete = $capabilities;
            unset($incomplete[$key]);
            yield 'capabilities without '.$key => [
                ['capabilities' => $incomplete],
                static fn (Exchanger $client) => $client->catalog->capabilities(Input\Route::id(2)),
            ];
        }
        foreach (['operation_contract', 'requirements'] as $key) {
            $incomplete = $preflight;
            unset($incomplete[$key]);
            yield 'preflight without '.$key => [
                ['preflight' => $incomplete],
                static fn (Exchanger $client) => $client->exchange->preflight('{"route_id":2,"amount":"10"}'),
            ];
        }
        $incomplete = $pricing;
        unset($incomplete['quote']['selector_fees']);
        yield 'quote without selector fees' => [
            $incomplete,
            static fn (Exchanger $client) => $client->exchange->quote(new Input\Quote('10', Input\Route::id(2))),
        ];
        yield 'wrong capabilities' => [
            ['capabilities' => $capabilities],
            static fn (Exchanger $client) => $client->catalog->capabilities(Input\Route::id(1)),
        ];
        yield 'unrelated quote' => [
            $pricing,
            static fn (Exchanger $client) => $client->exchange->quote(new Input\Quote('10', Input\Route::id(1))),
        ];
        yield 'inconsistent snapshot' => [
            ['quote' => $pricing['quote'], 'snapshot' => ['route_id' => 3] + $snapshot],
            static fn (Exchanger $client) => $client->exchange->quote('{"amount":"10","from":"BTC","to":"USD"}'),
        ];
        $blankQuote = $pricing;
        $blankQuote['quote']['amounts']['receive'] = '';
        yield 'empty quote amount' => [
            $blankQuote,
            static fn (Exchanger $client) => $client->exchange->quote(new Input\Quote('10', Input\Route::id(2))),
        ];
        yield 'unrelated preflight' => [
            ['preflight' => $preflight],
            static fn (Exchanger $client) => $client->exchange->preflight('{"route_id":1,"amount":"10"}'),
        ];
        yield 'unrelated simulation' => [
            ['simulation' => [
                'id' => 'simulation', 'event_id' => 'event', 'will_create_order' => false,
                'created_task_id' => null, 'preflight' => $preflight,
            ]],
            static fn (Exchanger $client) => $client->exchange->simulate(new Input\NewOrder(new Input\Quote('10', Input\Route::id(1)))),
        ];
        yield 'wrong payout' => [
            ['payout' => $payout, 'confirmation_required' => true],
            static fn (Exchanger $client) => $client->payouts->get('71'),
        ];
        $blankPayout = $payout;
        $blankPayout['amount']['base'] = ' ';
        yield 'missing debit amount' => [
            ['payout' => $blankPayout, 'confirmation_required' => true],
            static fn (Exchanger $client) => $client->payouts->get(72),
        ];
        yield 'wrong payout preview currency' => [
            ['preview' => [
                'amount' => $payout['amount'], 'currency' => $payout['currency'], 'fees' => ['percent' => '0', 'fixed' => '2'],
                'precision' => 2, 'confirmation_required' => true, 'calculated_at' => '2026-12-31T08:15:00Z',
            ]],
            static fn (Exchanger $client) => $client->payouts->preview('{"wallet":"destination","currency_id":1}'),
        ];
        yield 'wrong payout creation currency' => [
            ['payout' => $payout, 'confirmation_required' => true, 'replayed' => false],
            static fn (Exchanger $client) => $client->payouts->request(new Input\Payout(1, 'destination'), 'payout-replay'),
        ];
        yield 'ping missing site' => [
            ['status' => 'ok', 'time' => self::CANARY],
            static fn (Exchanger $client) => $client->system->check(),
        ];
        yield 'order missing amounts' => [
            ['id' => 1, 'public_id' => self::CANARY],
            static fn (Exchanger $client) => $client->orders->find(self::CANARY),
        ];
        $payment = [
            'checking' => false,
            'provider_confirmed' => false,
            'provider_confirmed_at' => null,
            'timeline' => [],
            'timeline_truncated' => false,
        ];
        $acceptedAt = '2026-12-31T12:15:00+04:00';
        foreach ([
            'missing current provider status' => [],
            'confirmation without a timestamp' => ['current_status' => null, 'provider_confirmed' => true],
            'timestamp without confirmation' => ['current_status' => null, 'provider_confirmed_at' => $acceptedAt],
            'invalid confirmation date' => [
                'current_status' => null, 'provider_confirmed' => true, 'provider_confirmed_at' => '2026-02-30T08:15:00Z',
            ],
        ] as $problem => $fields) {
            yield $problem => [
                ['order' => ['public_id' => '1', 'tracking_id' => self::CANARY], 'payment' => $fields + $payment],
                static fn (Exchanger $client) => $client->payments->status(self::CANARY),
            ];
        }
        yield 'missing payment details' => [
            ['payment_instructions' => [
                'tracking_id' => self::CANARY,
                'status' => 'ready',
                'mode' => 'checkout',
                'amount' => '50',
                'payment_expires_at' => null,
                'currency' => 'USD',
                'network' => null,
            ]],
            static fn (Exchanger $client) => $client->payments->instructions(self::CANARY),
        ];
        yield 'blank payment amount' => [
            ['payment_instructions' => [
                'tracking_id' => self::CANARY, 'status' => 'ready', 'mode' => 'checkout',
                'amount' => '', 'payment_expires_at' => null, 'currency' => 'USD',
                'network' => null, 'details' => ['checkout_url' => 'https://example.test/pay'],
            ]],
            static fn (Exchanger $client) => $client->payments->instructions(self::CANARY),
        ];
        yield 'missing receipt continuation' => [
            ['receipts' => [], 'extension' => self::CANARY],
            static fn (Exchanger $client) => $client->payments->receipts(self::CANARY),
        ];
        $receipt = ['id' => 12, 'mime_type' => null, 'size_bytes' => null, 'created_at' => null];
        $next = ['id' => 13] + $receipt;
        yield 'receipts not advancing' => [
            ['receipts' => [$receipt], 'next_after_id' => 12],
            static fn (Exchanger $client) => $client->payments->receipts(self::CANARY, afterId: 12),
        ];
        yield 'receipt IDs reversed' => [
            ['receipts' => [$next, $receipt], 'next_after_id' => null],
            static fn (Exchanger $client) => $client->payments->receipts(self::CANARY),
        ];
        yield 'oversized receipt window' => [
            ['receipts' => [$receipt, $next], 'next_after_id' => null],
            static fn (Exchanger $client) => $client->payments->receipts(self::CANARY, limit: 1),
        ];
        yield 'receipt cursor skips records' => [
            ['receipts' => [$receipt], 'next_after_id' => 13],
            static fn (Exchanger $client) => $client->payments->receipts(self::CANARY, limit: 1),
        ];
        yield 'empty receipts with continuation' => [
            ['receipts' => [], 'next_after_id' => 13],
            static fn (Exchanger $client) => $client->payments->receipts(self::CANARY),
        ];
        yield 'incorrect field upload token' => [
            ['file' => ['token' => self::CANARY, 'public_id' => 1]],
            static fn (Exchanger $client) => $client->files->attachField(1, 'in', 1, new Upload('a.csv', 'fixture', 'text/csv')),
        ];
        $intent = self::pendingIntent();
        $committed = ['status' => 'committed'] + $intent;
        $photo = new Upload('card.jpg', 'synthetic', 'image/jpeg');
        yield 'allocation returned a committed intent' => [
            ['upload_intent' => $committed],
            static fn (Exchanger $client) => $client->files->begin(new Input\Intent('card_verification')),
        ];
        yield 'allocation changed the verification purpose' => [
            ['upload_intent' => $intent],
            static fn (Exchanger $client) => $client->files->begin(new Input\Intent('identity_verification')),
        ];
        yield 'commit returned a pending intent' => [
            ['upload_intent' => $intent],
            static fn (Exchanger $client) => $client->files->commit($intent['uuid'], $photo),
        ];
        yield 'commit refers to another UUID' => [
            ['upload_intent' => $committed],
            static fn (Exchanger $client) => $client->files->commit('abcdef01-1234-4000-8000-000000000002', $photo),
        ];
        yield 'commit changed the uploaded file length' => [
            ['upload_intent' => ['file' => ['size' => 8]] + $committed],
            static fn (Exchanger $client) => $client->files->commit($intent['uuid'], $photo),
        ];
        yield 'status refers to another UUID' => [
            ['upload_intent' => $intent],
            static fn (Exchanger $client) => $client->files->status('abcdef01-1234-4000-8000-000000000002'),
        ];
        foreach ([
            'missing upload UUID format' => ['uuid' => self::CANARY],
            'nonpositive upload ID' => ['id' => 0],
            'blank upload status' => ['status' => ' '],
            'negative file size' => ['file' => ['size' => -1]],
            'invalid file checksum length' => ['file' => ['checksum' => str_repeat('a', 63)]],
            'invalid file checksum characters' => ['file' => ['checksum' => str_repeat('x', 64)]],
            'negative upload limit' => ['max_bytes' => -1, 'allowed_extensions' => []],
            'zero upload limit with available extensions' => ['max_bytes' => 0],
            'zero limit after commit' => ['status' => 'committed', 'max_bytes' => 0, 'allowed_extensions' => []],
        ] as $problem => $fields) {
            yield $problem => [
                ['upload_intent' => $fields + $intent],
                static fn (Exchanger $client) => $client->files->status($intent['uuid']),
            ];
        }
    }

    /**
     * Reserves a card photograph and follows the slot using its returned UUID.
     * A post-commit recovery can already report consumption. Reads must also preserve
     * newer states and a pending slot disabled by a change to the upload policy.
     *
     * @return void
     */
    public function testUploadLifecyclePreservesWireIdentifiersAndNullableMetadata(): void
    {
        $intent = self::pendingIntent();
        $checksum = strtoupper(hash('sha256', 'synthetic'));
        $committed = ['status' => 'committed', 'file' => ['checksum' => $checksum, 'size' => 9]] + $intent;
        $mock = new MockHandler([
            self::envelope(['upload_intent' => $intent]),
            self::envelope(['upload_intent' => $committed]),
            self::envelope(['upload_intent' => ['status' => 'consumed'] + $intent]),
            self::envelope(['upload_intent' => ['status' => 'future_state'] + $intent]),
            self::envelope(['upload_intent' => ['allowed_extensions' => [], 'max_bytes' => 0] + $intent]),
        ]);
        $files = self::client($mock)->files;
        $pending = $files->begin(new Input\Intent('card_verification'))->data;
        self::assertNull($pending->file->size);
        $photo = new Upload('card.jpg', 'synthetic', 'image/jpeg');
        $stored = $files->commit(strtoupper($pending->uuid), $photo)->data;
        self::assertSame($checksum, $stored->file->checksum);
        $recovered = $files->commit($pending->uuid, $photo)->data;
        self::assertSame('consumed', $recovered->status);
        self::assertNull($recovered->file->size);
        self::assertSame('future_state', $files->status($pending->uuid)->data->status);
        $disabled = $files->status(strtoupper($pending->uuid))->data;
        self::assertSame(0, $disabled->maxBytes);
        self::assertSame([], $disabled->allowedExtensions);
    }

    /**
     * Follows a manual review using its opaque public reference. Extra response
     * fields are ignored and each document retains its original upload UUID.
     *
     * @return void
     */
    public function testIdentityUsesOpaquePublicReferenceAndDocumentUuids(): void
    {
        $record = self::identityRecord() + ['full_name' => false, 'files' => false];
        $mock = new MockHandler([
            self::envelope(['verification' => $record]),
            self::envelope(['verification' => $record]),
            self::envelope(['actions' => [
                'status' => $record['status'],
                'allowed_actions' => ['wait_review' => ['allowed' => true], 'resubmit_after_reject' => ['allowed' => false]],
            ]]),
        ]);
        $verification = self::client($mock)->verification;
        $document = strtoupper(self::pendingIntent()['uuid']);
        $input = new Input\Identity(fileIntentsByField: ['id' => [$document]]);
        $submitted = $verification->submitIdentity($input)->data;
        self::assertStringContainsString($document, (string) $mock->getLastRequest()?->getBody());
        self::assertSame('manual_kyc', $submitted->source);
        self::assertSame('KYC-001', $submitted->uuid);
        self::assertSame('pending', $verification->identity($submitted->uuid)->data->status->key);
        self::assertTrue($verification->identityActions($submitted->uuid)->data->allowedActions->waitReview->allowed);
    }

    /**
     * Supplies a manual submission with an opaque reference distinct from its
     * database ID and any of its uploaded documents.
     *
     * @return array{id:int, uuid:string, source:string, purpose:string, status:array<string, mixed>, review:array<string, null>, created_at:null, updated_at:null}
     */
    private static function identityRecord(): array
    {
        return [
            'id' => 1,
            'uuid' => 'KYC-001',
            'source' => 'manual_kyc',
            'purpose' => 'identity',
            'status' => [
                'key' => 'pending', 'label' => 'Pending', 'is_final_approved' => false,
                'verification_id' => 1, 'verification_uuid' => 'KYC-001',
            ],
            'review' => ['reason' => null, 'comment' => null, 'reviewed_at' => null],
            'created_at' => null,
            'updated_at' => null,
        ];
    }

    /**
     * Provides both identifiers of the same reservation. Metadata is nullable until
     * storage has accepted the first complete upload.
     *
     * @return array{id:int, uuid:string, purpose:string, status:string, allowed_extensions:list<string>, max_bytes:int, file:array{size:null, checksum:null}}
     */
    private static function pendingIntent(): array
    {
        return [
            'id' => 15,
            'uuid' => 'abcdef01-1234-4000-8000-000000000001',
            'purpose' => 'card_verification',
            'status' => 'pending',
            'allowed_extensions' => ['jpg'],
            'max_bytes' => 1_000_000,
            'file' => ['size' => null, 'checksum' => null],
        ];
    }

    /**
     * Verifies receipt lists at and beyond the boundary before item hydration.
     * The rejected page intentionally contains malformed private records.
     */
    public function testReceiptCapacityPrecedesItemValidation(): void
    {
        $receipts = array_map(static fn (int $id): array => [
            'id' => $id, 'mime_type' => null, 'size_bytes' => null, 'created_at' => null,
        ], range(1, 100));
        $mock = new MockHandler([
            self::envelope(['receipts' => $receipts, 'next_after_id' => 100]),
            self::envelope(['receipts' => array_fill(0, 101, ['private' => self::CANARY]), 'next_after_id' => null]),
        ]);
        $payments = self::client($mock)->payments;
        $first = $payments->receipts('fixture', limit: 100);
        self::assertCount(100, $first->data->receipts);
        self::assertSame(100, $first->data->receipts[99]->id);
        self::assertSame(100, $first->data->nextAfterId);
        $this->expectException(ProtocolException::class);
        $this->expectExceptionMessage('page exceeds');
        $payments->receipts('fixture', afterId: $first->data->nextAfterId);
    }

    /**
     * Checks that request and response models redact routine log representations
     * without altering data that callers need to submit or process explicitly.
     */
    public function testSensitiveObjectsRemainUsableOutsideDiagnostics(): void
    {
        $quote = new Input\Quote('123.4500', Input\Route::id(42), promoCode: self::CANARY);
        $order = new Input\NewOrder($quote, incomeAccount: self::CANARY, userFields: [0 => self::CANARY]);
        $file = Model\OrderFieldUpload::decode((object) [
            'token' => self::CANARY, 'public_id' => 'id', 'name' => 'document',
            'extension' => 'jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 18,
            'expires_at' => '2026-12-31T08:15:00Z',
        ]);

        foreach ([$quote, $order, $file, new Input\Identity(['name' => self::CANARY]), new Input\Payout(1, self::CANARY)] as $sensitive) {
            self::assertStringNotContainsString(self::CANARY, json_encode($sensitive, JSON_THROW_ON_ERROR));
            self::assertStringNotContainsString(self::CANARY, print_r($sensitive, true));
        }
        self::assertSame(self::CANARY, $file->token);
        self::assertStringContainsString('"user_fields":{"0":"'.self::CANARY.'"}', $order->json());
    }

    /**
     * Both discovery requests must send the same route selector in the query.
     * Only the details endpoint returns the operation contract directly.
     * Capabilities also link the contract to their own route and snapshot.
     *
     * @return void
     */
    public function testRouteSelectorsAreSharedByResolveAndCapabilities(): void
    {
        $contract = [
            'version' => 'operation-contract-v1',
            'route' => ['id' => 2, 'status' => 1, 'is_enabled' => true],
            'operation' => (object) [],
            'snapshot' => [
                'version' => 'route-snapshot-v1', 'route_id' => 2, 'hash' => str_repeat('a', 64),
                'expiry_signature' => str_repeat('f', 64),
                'generated_at' => '2026-12-31T08:15:00Z', 'expires_at' => '2026-12-31T08:30:00Z',
            ],
            'contract' => [
                'quote_endpoint' => '/quote',
                'preflight_endpoint' => '/check',
                'order_endpoint' => '/submit',
                'amount_side' => 'give',
                'currency_fields' => ['from', 'to'],
                'dynamic_fields' => (object) [],
            ],
        ];
        $capabilities = [
            'version' => 'route-capabilities-v1',
            'route_id' => 2,
            'actions' => (object) [],
            'endpoints' => (object) [],
            'snapshot' => $contract['snapshot'],
            'status' => (object) [],
            'amounts' => (object) [],
            'fields' => [],
            'rate' => ['selector_fees' => ['mode' => 'single', 'title' => null, 'text' => null, 'options' => []]],
            'operation_contract' => $contract,
        ];
        foreach ([
            'route_id=2' => Input\Route::id(2),
            'from_currency_id=7&to_currency_id=8' => Input\Route::pair(7, 8),
            'from=BTC&to=USD' => Input\Route::pair('BTC', 'USD'),
            'from=BTC&to_currency_id=8' => Input\Route::pair('BTC', 8),
            'from_currency_id=7&to=USD' => Input\Route::pair(7, 'USD'),
        ] as $query => $selector) {
            $mock = new MockHandler([
                self::envelope($contract),
                self::envelope(['capabilities' => $capabilities]),
            ]);
            $catalog = self::client($mock)->catalog;
            $details = $catalog->resolve($selector)->data;
            self::assertNotNull($mock->getLastRequest());
            self::assertSame('GET', $mock->getLastRequest()->getMethod());
            self::assertSame('/api/v3/private/exchange/routes/details?'.$query, $mock->getLastRequest()->getRequestTarget());
            self::assertSame('operation-contract-v1', $details->version);
            self::assertSame($details->route->id, $details->snapshot->routeId);
            self::assertSame('/quote', $details->contract->quoteEndpoint);
            self::assertSame('/check', $details->contract->preflightEndpoint);
            self::assertSame('/submit', $details->contract->orderEndpoint);
            self::assertSame('give', $details->contract->amountSide);
            self::assertSame(['from', 'to'], $details->contract->currencyFields);
            self::assertNotNull($details->contract->dynamicFields);

            $form = $catalog->capabilities($selector)->data;
            self::assertSame('GET', $mock->getLastRequest()->getMethod());
            self::assertSame('/api/v3/private/exchange/routes/capabilities?'.$query, $mock->getLastRequest()->getRequestTarget());
            self::assertSame($details->route->id, $form->routeId);
            self::assertNotNull($form->operationContract);
            self::assertSame($details->version, $form->operationContract->version);
            self::assertSame('/quote', $form->operationContract->contract->quoteEndpoint);
        }
    }

    /**
     * Order detail carries amounts alongside its status. The polling resource
     * needs only the public references, status flags and the update time.
     *
     * @return void
     */
    public function testOrderDetailsAndSummaryExposeTheSameStatus(): void
    {
        $identity = ['public_id' => 'EX-42', 'tracking_id' => null];
        $state = [
            'id' => 1, 'key' => 'paid', 'name' => 'Paid',
            'is_final' => false, 'is_payment_flow' => false, 'is_problem' => false,
        ];
        $mock = new MockHandler([
            self::envelope($identity + [
                'id' => 42,
                'status' => $state,
                'amounts' => ['give' => '10.00', 'receive' => '9.50'],
            ]),
            self::envelope(['order' => $identity, 'status' => $state, 'updated_at' => null]),
        ]);
        $client = self::client($mock);
        $orders = $client->orders;
        $order = $orders->find('EX-42')->data;
        self::assertNotNull($mock->getLastRequest());
        self::assertSame('/api/v3/private/exchange/orders/EX-42', $mock->getLastRequest()->getUri()->getPath());
        self::assertSame('paid', $order->status->key);
        self::assertSame('9.50', $order->amounts->receive);

        $summary = $orders->summary($order->publicId)->data;
        self::assertSame('/api/v3/private/exchange/orders/EX-42/status-summary', $mock->getLastRequest()->getUri()->getPath());
        self::assertSame($order->publicId, $summary->order->publicId);
        self::assertSame($order->status->key, $summary->status->key);
        self::assertNull($summary->updatedAt);
        self::assertNotContains('get', get_class_methods($client->history));
        self::assertNotContains('status', get_class_methods($orders));
    }

    /**
     * Exercises fee selection and handover fields in a canonical order body.
     * Explicit false and exact decimal values must survive JSON serialization.
     */
    public function testOrderCarriesOnlyCurrentWireFields(): void
    {
        $quote = new Input\Quote(
            '10.0000',
            Input\Route::pair(2, 3),
            cityId: 4,
            selectedFees: [new Input\Fee(7, 'individual')],
            checkboxAgreements: ['discount' => false],
        );
        $order = new Input\NewOrder($quote, 'source', 'destination', outcomeAmount: '9.2000', handover: Input\Handover::office(5));
        self::assertSame([
            'from_currency_id' => 2,
            'to_currency_id' => 3,
            'amount' => '10.0000',
            'city_id' => 4,
            'selected_fees' => [['id' => 7, 'scope' => 'individual']],
            'checkbox_agreements' => ['discount' => false],
            'income_account' => 'source',
            'outcome_account' => 'destination',
            'outcome_amount' => '9.2000',
            'handover' => ['method' => 'office', 'office_id' => 5],
        ], json_decode($order->json(), true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * An approved draft may be submitted after the customer's form has changed.
     * Neither references inside that form nor an exported preview may edit the draft.
     *
     * @return void
     */
    public function testOrderRetainsItsReviewedFields(): void
    {
        $option = '007';
        $answer = (object) ['bank' => &$option];
        $quote = new Input\Quote('1.00', Input\Route::id(1), checkboxAgreements: ['fee' => false]);
        $draft = new Input\NewOrder($quote, fieldsOut: ['answer' => [$answer], 'bank' => &$option]);
        $reviewed = $draft->json();
        $option = '008';
        $answer->extra = 'new';
        $preview = $draft->fields();
        self::assertInstanceOf(\stdClass::class, $preview['checkbox_agreements']);
        $preview['checkbox_agreements']->fee = true;

        self::assertSame($reviewed, $draft->json());
        self::assertStringContainsString('"fee":false', $quote->json());
    }

    /**
     * Uses a short outbound budget so body validation can be observed directly.
     * Only the in-memory Guzzle queue can receive requests in these tests.
     */
    private static function client(MockHandler $mock): Exchanger
    {
        return new Exchanger(new Configuration(
            'https://example.test',
            new Credentials('1|example', 'test-hmac-secret'),
            http: new Client(['handler' => $mock]),
            maxRequestBodyBytes: 512,
        ));
    }

    /**
     * Wraps synthetic records in a valid envelope with trace information.
     *
     * @param array<string, mixed> $result
     */
    private static function envelope(#[SensitiveParameter] array $result): Response
    {
        return new Response(200, [], json_encode([
            'state' => 0,
            'message' => 'OK',
            'meta' => [
                'request_id' => 'req-test',
                'correlation_id' => 'corr-test',
                'timestamp' => '2026-12-31T08:15:00Z',
            ],
            'result' => $result,
        ], JSON_THROW_ON_ERROR));
    }
}
