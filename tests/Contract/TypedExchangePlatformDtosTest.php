<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Model;
use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Protects typed nested response contracts while retaining the complete server wire object.
 */
final class TypedExchangePlatformDtosTest extends TestCase
{
    /**
     * Historical order rates can be display text. Both money fields still
     * need values, and an exact zero must remain distinct from a blank answer.
     *
     * @return void
     */
    public function testOrderAmountsRequireNonemptyMonetaryStrings(): void
    {
        $fields = (object) ['give' => '0.00', 'receive' => '10.000', 'rate' => '1 USD = 1 USDT'];
        self::assertSame('0.00', Model\OrderAmounts::decode($fields)->give);

        $fields->give = '';
        $this->expectException(ProtocolException::class);
        Model\OrderAmounts::decode($fields);
    }

    /**
     * Each side of an exchange can use a different kind of route selector.
     * The resulting quote and order bodies must use the same field names.
     *
     * @return void
     */
    public function testPricingPreservesMixedRouteSelectors(): void
    {
        $quote = new Input\Quote('10.040', Input\Route::pair(7, 'USDT'));
        $expected = ['from_currency_id' => 7, 'to' => 'USDT', 'amount' => '10.040'];

        self::assertSame($expected, $quote->fields());
        self::assertSame($expected, (new Input\NewOrder($quote))->fields());
        self::assertSame(
            ['from' => 'USD', 'to_currency_id' => 8, 'amount' => '10'],
            (new Input\Quote('10', Input\Route::pair('USD', 8)))->fields(),
        );
    }

    /**
     * Invalid selectors cannot be used to build pricing input.
     * Cases cover both identifier and literal currency selection.
     *
     * @param callable(): Input\Route $buildRoute
     */
    #[DataProvider('invalidRouteSelectors')]
    public function testPricingRejectsInvalidRouteSelectors(callable $buildRoute): void
    {
        $this->expectException(InputException::class);
        $buildRoute();
    }

    /**
     * Exercises both sides of an incomplete pair and invalid route numbers.
     *
     * @return iterable<string, array{callable(): Input\Route}>
     */
    public static function invalidRouteSelectors(): iterable
    {
        yield 'zero route ID' => [static fn (): Input\Route => Input\Route::id(0)];
        yield 'source only' => [static fn (): Input\Route => Input\Route::pair(1, '')];
        yield 'destination only' => [static fn (): Input\Route => Input\Route::pair('  ', 'USD')];
        yield 'negative ID' => [static fn (): Input\Route => Input\Route::pair('USD', -1)];
    }

    /**
     * Verifies payment status and timeline members have stable native types.
     *
     * @return void
     */
    public function testPaymentStatusDecodesProviderEvents(): void
    {
        $wire = self::object([
            'order' => ['public_id' => 'EX-42', 'tracking_id' => null],
            'payment' => [
                'checking' => false,
                'provider_confirmed' => true,
                'provider_confirmed_at' => '2026-12-05T12:00:00Z',
                'current_status' => ['key' => 'settled', 'value' => 4, 'updated_at' => null],
                'timeline' => [
                    ['key' => 'received', 'status_value' => null, 'state' => 'done', 'occurred_at' => null],
                ],
                'timeline_truncated' => false,
                'new_provider_field' => 'retained',
            ],
        ]);

        $status = Model\ExchangeOrderPaymentStatus::decode($wire);

        self::assertNotNull($status->payment->currentStatus);
        self::assertSame('settled', $status->payment->currentStatus->key);
        self::assertSame(4, $status->payment->currentStatus->value);
        self::assertSame('received', $status->payment->timeline[0]->key);
        self::assertNull($status->payment->timeline[0]->statusValue);
        self::assertSame($wire, $status->raw);
    }

    /**
     * Ensures malformed nested provider values fail at the response boundary.
     *
     * @return void
     */
    public function testPaymentStatusRejectsNumericStringsInProviderEvents(): void
    {
        $wire = self::object([
            'order' => ['public_id' => 'EX-42', 'tracking_id' => null],
            'payment' => [
                'checking' => false,
                'provider_confirmed' => false,
                'provider_confirmed_at' => null,
                'current_status' => null,
                'timeline' => [['key' => 'received', 'status_value' => '4', 'state' => 'active', 'occurred_at' => null]],
                'timeline_truncated' => false,
            ],
        ]);

        $this->expectException(ProtocolException::class);

        Model\ExchangeOrderPaymentStatus::decode($wire);
    }

    /**
     * A quote lists available options at its root and records the customer's
     * selected fee IDs and scopes in adjustments. No order draft is exposed.
     *
     * @return void
     */
    public function testQuoteKeepsAvailableAndSelectedFeesSeparate(): void
    {
        $quote = Model\ExchangeQuote::decode(self::object([
            'selector_fees' => [
                'mode' => 'single',
                'options' => [['id' => 7, 'scope' => 'common', 'name' => 'Priority', 'description' => 'Fast processing']],
            ],
            'adjustments' => [
                'selected_fees' => [['id' => 7, 'scope' => 'common']],
                'card_verification_required' => false,
            ],
        ] + self::quote()));

        self::assertSame('Priority', $quote->selectorFees->options[0]->name);
        self::assertNotNull($quote->adjustments);
        self::assertSame(7, $quote->adjustments->selectedFees[0]->id ?? null);
        self::assertSame('common', $quote->adjustments->selectedFees[0]->scope ?? null);
        self::assertFalse($quote->adjustments->cardVerificationRequired);
        self::assertEqualsCanonicalizing(
            ['raw', 'selectorFees', 'route', 'amounts', 'components', 'rate', 'baseRate', 'adjustments', 'promo'],
            array_keys(get_object_vars($quote)),
        );
        self::assertEqualsCanonicalizing(
            ['raw', 'cityId', 'selectedFees', 'checkboxFees', 'cardVerificationRequired'],
            array_keys(get_object_vars($quote->adjustments)),
        );
    }

    /**
     * Checks localized validation messages and open issue metadata in preflight.
     *
     * @return void
     */
    public function testPreflightDecodesNestedChecksAndErrors(): void
    {
        $wire = self::object([
            'allowed' => false,
            'checks' => ['local' => 'failed', 'external' => 'deferred'],
            'missing_fields' => [['field' => 'outcome_account', 'type' => 'string', 'message' => 'Required']],
            'validation_errors' => ['outcome_account' => ['Required', 'Check format']],
            'validation_issues' => [[
                'field' => 'outcome_account',
                'code' => 'invalid_requisite',
                'message' => 'Check format',
                'severity' => 'error',
                'meta' => ['hint' => 'server-specific'],
            ]],
        ] + self::preflightContext());

        $preflight = Model\ExchangeOrderPreflight::decode($wire);

        self::assertFalse($preflight->allowed);
        self::assertSame('failed', $preflight->checks->local);
        self::assertSame('outcome_account', $preflight->missingFields[0]->field);
        self::assertSame(['Required', 'Check format'], $preflight->validationErrors['outcome_account']);
        self::assertSame('invalid_requisite', $preflight->validationIssues[0]->code);
        self::assertInstanceOf(stdClass::class, $preflight->validationIssues[0]->meta);
        self::assertSame('server-specific', $preflight->validationIssues[0]->meta->hint);
        self::assertSame('100.000000000000000001', $preflight->quote->amounts->give);
        self::assertSame($wire, $preflight->raw);
    }

    /**
     * Keeps the API's empty-list representation of validation errors usable.
     *
     * @return void
     */
    public function testPreflightAcceptsAnEmptyErrorList(): void
    {
        $wire = self::object([
            'allowed' => true,
            'checks' => ['local' => 'passed', 'external' => 'deferred'],
            'missing_fields' => [],
            'validation_errors' => [],
            'validation_issues' => [],
        ] + self::preflightContext());

        $preflight = Model\ExchangeOrderPreflight::decode($wire);
        self::assertTrue($preflight->allowed);
        self::assertSame([], $preflight->validationErrors);

        $simulation = Model\Simulation::decode((object) [
            'id' => 'simulation-1',
            'will_create_order' => false,
            'created_task_id' => null,
            'preflight' => $wire,
            'event_id' => 'event-1',
        ]);
        self::assertTrue($simulation->preflight->allowed);
    }

    /**
     * Confirms action maps remain extensible while every action is typed.
     *
     * @return void
     */
    public function testRouteCapabilitiesDecodesNamedActionsAndEndpoints(): void
    {
        $wire = self::object([
            'version' => 'route-capabilities-v1',
            'route_id' => 15,
            'status' => (object) [],
            'amounts' => (object) [],
            'rate' => ['selector_fees' => ['mode' => 'single', 'title' => null, 'text' => null, 'options' => []]],
            'actions' => [
                'future_action' => [
                    'available' => true,
                    'authorized' => null,
                    'method' => 'POST',
                    'endpoint' => '/future',
                    'scope' => 'future:write',
                    'required_scopes_any' => ['future:write', 'future:admin'],
                ],
            ],
            'fields' => [[
                'key' => 'amount',
                'type' => 'decimal',
                'source' => 'amount',
                'required' => true,
                'aliases' => ['income_amount'],
            ]],
            'endpoints' => ['future_endpoint' => '/future/{id}'],
            'snapshot' => self::snapshot(),
            'future_contract_data' => ['version' => 2],
        ]);

        $capabilities = Model\RouteCapabilities::decode($wire);

        self::assertTrue($capabilities->actions['future_action']->available);
        self::assertNull($capabilities->actions['future_action']->authorized);
        self::assertSame(['future:write', 'future:admin'], $capabilities->actions['future_action']->requiredScopesAny);
        self::assertSame('/future/{id}', $capabilities->endpoints['future_endpoint']);
        $field = $capabilities->fields[0] ?? self::fail('Missing route amount field.');
        self::assertSame('amount', $field->key);
        self::assertArrayNotHasKey('aliases', get_object_vars($field));
        self::assertSame($wire, $capabilities->raw);
    }

    /**
     * Types the stable quota but preserves evolving client-health diagnostics.
     *
     * @return void
     */
    public function testClientHealthUsesQuotaTypesAndOpenDiagnostics(): void
    {
        $wire = self::object([
            'version' => 'client-health-v1',
            'status' => 'ok',
            'client' => ['id' => 7, 'future_flag' => true],
            'token' => null,
            'quota' => [
                'day' => ['limit' => 100, 'used' => 2, 'remaining' => 98, 'resets_at' => '2026-12-06T00:00:00Z'],
                'month' => ['limit' => null, 'used' => 2, 'remaining' => null, 'resets_at' => '2027-01-01T00:00:00Z'],
                'billable' => true,
            ],
            'security' => null,
            'webhooks' => (object) [],
            'contracts' => (object) [],
            'time' => '2026-12-05T12:00:00Z',
        ]);

        $health = Model\ClientApiHealth::decode($wire);

        self::assertNotNull($health->quota);
        self::assertSame(98, $health->quota->day->remaining);
        self::assertNull($health->quota->month->limit);
        self::assertTrue($health->client->future_flag);
    }

    /**
     * Carries a named rate and an explicit false through order preparation without changing object maps.
     *
     * @return void
     */
    public function testQuoteAndOrderPayloadsPreserveTypedValues(): void
    {
        $quote = new Input\Quote('100.50', route: Input\Route::id(15), typeRate: 'fixed', checkboxAgreements: [], cardVerificationRequired: false);
        $order = new Input\NewOrder($quote, fieldsIn: [], outcomeAmount: '99.75');

        $payload = $order->fields();

        self::assertSame('fixed', $payload['type_rate'] ?? null);
        self::assertFalse($payload['card_verification_required'] ?? null);
        self::assertInstanceOf(stdClass::class, $payload['checkbox_agreements'] ?? null);
        self::assertInstanceOf(stdClass::class, $payload['fields_in'] ?? null);
        self::assertSame('99.75', $payload['outcome_amount'] ?? null);
    }

    /**
     * Encodes a synthetic array through JSON to reproduce the transport's object/list decoding.
     *
     * @param array<string, mixed> $fields
     * @return stdClass
     *
     * @throws JsonException If a test vector contains a value that cannot be encoded.
     */
    private static function object(array $fields): stdClass
    {
        $value = json_decode(json_encode($fields, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
        self::assertInstanceOf(stdClass::class, $value);

        return $value;
    }

    /**
     * Keeps verification rules and the operation contract on the same route
     * as the quote, including when the local preflight checks fail.
     *
     * @return array<string, mixed>
     */
    private static function preflightContext(): array
    {
        $verification = [
            'required' => false,
            'current' => ['key' => 'not_submitted', 'label' => '', 'is_final_approved' => false],
        ];

        return [
            'quote' => self::quote(),
            'snapshot' => self::snapshot(),
            'requirements' => ['identity' => $verification, 'card' => $verification],
            'operation_contract' => [
                'version' => 'operation-contract-v1',
                'route' => self::quote()['route'],
                'operation' => (object) [],
                'snapshot' => self::snapshot(),
                'contract' => (object) [],
            ],
        ];
    }

    /**
     * Supplies the stable fields needed by the quote decoder.
     *
     * @return array<string, mixed>
     */
    private static function quote(): array
    {
        return [
            'route' => ['id' => 15, 'status' => 1, 'is_enabled' => true, 'name' => 'Example', 'from' => null, 'to' => null],
            'amounts' => ['give' => '100.000000000000000001', 'receive' => '99.95'],
            'rate' => ['value' => '0.9995', 'modes' => (object) []],
            'selector_fees' => ['mode' => 'single', 'options' => []],
        ];
    }

    /**
     * Supplies a signed route snapshot with its dates unchanged.
     *
     * @return array<string, int|string>
     */
    private static function snapshot(): array
    {
        return [
            'version' => 'route-snapshot-v1',
            'route_id' => 15,
            'hash' => 'synthetic-hash',
            'expiry_signature' => str_repeat('f', 64),
            'generated_at' => '2026-12-05T12:00:00Z',
            'expires_at' => '2026-12-05T12:05:00Z',
        ];
    }

}
