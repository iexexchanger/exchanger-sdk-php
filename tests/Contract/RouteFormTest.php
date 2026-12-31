<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Model;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Exercises the route form published by both discovery endpoints.
 * An option code with leading zeros must survive display, comparison and submission.
 */
final class RouteFormTest extends TestCase
{
    /**
     * The same selection can drive different sibling fields within each form group.
     * Preserve the raw schema alongside typed access to known properties.
     *
     * @return void
     */
    public function testBothDiscoveryEndpointsExposeTheSameFieldContract(): void
    {
        $fields = (object) [
            'direction_fields' => [
                (object) [
                    'key' => 'bank',
                    'type' => 'select',
                    'required' => true,
                    'options' => [(object) ['value' => '007', 'label' => 'Local bank']],
                ],
                (object) [
                    'key' => 'branch',
                    'type' => 'text',
                    'required' => false,
                    'required_when' => (object) ['field' => 'bank', 'value' => '007'],
                    'future_attribute' => true,
                ],
            ],
        ];
        $contract = (object) [
            'version' => 'operation-contract-v1',
            'route' => (object) ['id' => 1, 'status' => 1, 'is_enabled' => true],
            'operation' => new stdClass(),
            'snapshot' => self::snapshot(),
            'contract' => (object) ['dynamic_fields' => $fields],
        ];
        $details = Model\OperationContract::decode($contract);
        $capabilities = Model\RouteCapabilities::decode((object) [
            'version' => 'route-capabilities-v1',
            'status' => new stdClass(),
            'amounts' => new stdClass(),
            'rate' => (object) ['selector_fees' => (object) ['mode' => 'single', 'title' => null, 'text' => null, 'options' => []]],
            'fields' => [],
            'route_id' => 1,
            'actions' => new stdClass(),
            'endpoints' => new stdClass(),
            'snapshot' => self::snapshot(),
            'dynamic_fields' => $fields,
            'operation_contract' => $contract,
        ]);

        self::assertNotNull($capabilities->operationContract);
        foreach ([
            $details->contract->dynamicFields,
            $capabilities->dynamicFields,
            $capabilities->operationContract->contract->dynamicFields,
        ] as $form) {
            self::assertNotNull($form);
            self::assertSame([], $form->fieldsIn);
            [$bank, $branch] = $form->directionFields;
            self::assertNotNull($bank->options);
            self::assertSame('007', $bank->options[0]->value);
            self::assertSame('Local bank', $bank->options[0]->label);
            self::assertTrue($bank->isRequired([]));
            self::assertTrue($branch->isRequired(['bank' => '007']));
            self::assertFalse($branch->isRequired(['bank' => '7']));
            self::assertFalse($branch->isRequired([]));
            self::assertTrue($branch->raw->future_attribute);
        }

        self::assertNull($capabilities->snapshot->formRevision);
    }

    /**
     * A malformed choice must fail the whole form before a customer can select it.
     *
     * @param array<string, mixed> $properties
     * @return void
     */
    #[DataProvider('malformedChoices')]
    public function testRejectsMalformedChoices(array $properties): void
    {
        $this->expectException(ProtocolException::class);
        Model\ExchangeDynamicField::decode(
            (object) ($properties + ['key' => 'bank', 'type' => 'select', 'required' => false]),
        );
    }

    /**
     * Covers the difference between a string code and an already rounded JSON number.
     *
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function malformedChoices(): iterable
    {
        yield 'numeric option' => [['options' => [(object) ['value' => 7, 'label' => 'Bank']]]];
        yield 'missing label' => [['options' => [(object) ['value' => '007']]]];
        yield 'numeric condition' => [['required_when' => (object) ['field' => 'bank', 'value' => 7]]];
        yield 'missing field reference' => [['required_when' => (object) ['value' => '007']]];
    }

    /**
     * Rejects a present revision that cannot identify the server-issued form.
     *
     * @return void
     */
    public function testInvalidFormRevisionIsRejected(): void
    {
        $snapshot = self::snapshot();
        $snapshot->form_revision = 'short';
        $this->expectException(ProtocolException::class);
        Model\RouteSnapshot::decode($snapshot);
    }

    /**
     * A valid snapshot can only accompany the route for which it was issued.
     * Detect a stale draft before attempting to submit the customer's order.
     *
     * @return void
     */
    public function testOrderRejectsAnotherRoutesSnapshot(): void
    {
        $snapshot = Model\RouteSnapshot::decode(self::snapshot());
        $this->expectException(InputException::class);
        new Input\NewOrder(new Input\Quote('10', Input\Route::id(2)), snapshot: $snapshot);
    }

    /**
     * A malformed expiry proof cannot be forwarded as a usable quote snapshot.
     * Verification of an otherwise well-formed proof remains a server operation.
     *
     * @return void
     */
    public function testSnapshotRejectsMalformedExpiryProof(): void
    {
        $snapshot = self::snapshot();
        $snapshot->expiry_signature = 'invalid';
        $this->expectException(ProtocolException::class);
        Model\RouteSnapshot::decode($snapshot);
    }

    /**
     * Checks that selectors preserve the route lookup method chosen by the caller.
     *
     * @return void
     */
    public function testSelectorsCannotMixModesOrSendAnIncompletePair(): void
    {
        self::assertSame(['from' => 'USD', 'to' => 'EUR'], Input\Route::pair('USD', 'EUR')->parameters());
        self::assertSame(['from_currency_id' => 1, 'to_currency_id' => 2], Input\Route::pair(1, 2)->parameters());
        self::assertSame(['route_id' => 4], Input\Route::id(4)->parameters());

        $this->expectException(InputException::class);
        Input\Route::pair('', 'USD');
    }

    /**
     * Builds a signed snapshot with the optional form revision omitted.
     *
     * @return stdClass
     */
    private static function snapshot(): stdClass
    {
        return (object) [
            'version' => 'route-snapshot-v1',
            'route_id' => 1,
            'hash' => str_repeat('a', 64),
            'expiry_signature' => str_repeat('b', 64),
            'generated_at' => '2026-12-31T10:00:00Z',
            'expires_at' => '2026-12-31T10:05:00Z',
        ];
    }
}
