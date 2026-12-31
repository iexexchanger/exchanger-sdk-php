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
        yield 'oversize JSON' => [static fn (Exchanger $client) => $client->exchange->preflight(new Input\NewOrder($quote, incomeAccount: str_repeat('x', 513)))];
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
        yield 'unsupported fee scope' => [static fn () => new Input\Fee(7, 'route')];
        yield 'invisible form key' => [static fn () => new Input\NewOrder($quote, fieldsOut: ["\0hidden" => 'destination'])->json()];
        yield 'amount precision' => [static fn () => new Input\Payout(1, 'destination', '0.0000000000000000001')];
        yield 'zero amount' => [static fn () => new Input\Quote('000.000', Input\Route::id(1))];
        yield 'invalid file group' => [static fn (Exchanger $client) => $client->files->attachField(1, self::CANARY, 1, new Upload('proof.png', 'file', 'image/png'))];
        yield 'invalid review scores' => [static fn () => new Input\Review(self::CANARY, 'text', trackingId: 'id', rating: 6)];
        yield 'ambiguous review' => [static fn () => new Input\Review(self::CANARY, 'text', orderId: 1, trackingId: 'id')];
        yield 'missing checkout context' => [static fn (Exchanger $client) => $client->verification->requirements()];
        yield 'missing receiving system' => [static fn (Exchanger $client) => $client->verification->requirements(incomePaymentSystem: 1)];
        yield 'missing sending system' => [static fn (Exchanger $client) => $client->verification->requirements(outcomePaymentSystem: 2)];
        yield 'blank order' => [static fn (Exchanger $client) => $client->verification->requirements(' ')];
        yield 'zero order' => [static fn (Exchanger $client) => $client->verification->requirements('0')];
        yield 'oversized order' => [static fn (Exchanger $client) => $client->verification->requirements(str_repeat('x', 129))];
        yield 'no verification' => [static fn () => new Input\Verification()];
        $uuid = self::pendingIntent()['uuid'];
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
            'error' => ['code' => 'example'],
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

        foreach (['0', '1', '"0"', '"1"', '"fixed"', '"floating"', 'null'] as $rate) {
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
            'quote' => ['route' => $route, 'amounts' => ['give' => '10', 'receive' => '8'], 'rate' => ['value' => '0.8']],
            'snapshot' => $snapshot,
        ];
        $verification = ['required' => false, 'current' => ['key' => 'not_submitted', 'label' => '', 'is_final_approved' => false]];
        $identity = self::identityRecord();
        unset($identity['source']);
        yield 'identity missing manual source' => [
            ['verification' => $identity],
            static fn (Exchanger $client) => $client->verification->submitIdentity(new Input\Identity()),
        ];
        yield 'wrong source in order identity' => [
            [
                'submitted' => ['identity' => ['source' => 'other'] + $identity],
                'requirements' => ['identity' => $verification, 'card' => $verification],
            ],
            static fn (Exchanger $client) => $client->verification->submit('order', new Input\Verification(identity: new Input\Identity())),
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
                static fn (Exchanger $client) => $client->verification->submitIdentity(new Input\Identity()),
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
        $preflight = $pricing + [
            'allowed' => true, 'can_create_order' => true, 'checks' => ['local' => 'passed', 'external' => 'deferred'],
            'missing_fields' => [], 'validation_errors' => [], 'validation_issues' => [],
            'operation_contract' => (object) [], 'requirements' => ['identity' => $verification, 'card' => $verification],
        ];
        $payout = [
            'id' => 72, 'status' => 'pending', 'currency' => ['id' => 2, 'code' => 'USD'],
            'amount' => ['requested' => '10', 'base' => '12', 'base_currency' => 'USDT'],
            'wallet' => self::CANARY, 'created_at' => null,
        ];
        yield 'wrong catalog route' => [$route, static fn (Exchanger $client) => $client->catalog->route(1)];
        yield 'wrong resolved route' => [['route' => $route], static fn (Exchanger $client) => $client->catalog->resolve(Input\Route::id(1))];
        yield 'wrong route details' => [['route' => $route], static fn (Exchanger $client) => $client->catalog->details(1)];
        yield 'wrong capabilities' => [
            ['capabilities' => [
                'version' => 'route-capabilities-v1', 'route_id' => 2, 'snapshot' => $snapshot,
                'actions' => (object) [], 'endpoints' => (object) [],
            ]],
            static fn (Exchanger $client) => $client->catalog->capabilities(1),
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
