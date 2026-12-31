<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Model;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

/**
 * Exercises the catalog and calculated rate projections independently.
 * A quoted price is an exact decimal string. A catalog fee may instead carry
 * a percentage sign or be unavailable for a particular mode.
 */
final class RateModesTest extends TestCase
{
    /**
     * Carry the customer's selection into the order without introducing a
     * mode when the caller delegates that decision to the installation.
     */
    public function testQuoteAndOrderUseNamedModesOnly(): void
    {
        foreach (['fixed', 'floating', null] as $mode) {
            $quote = new Input\Quote('10', Input\Route::id(3), typeRate: $mode);
            $order = new Input\NewOrder($quote);
            self::assertSame($mode, $quote->fields()['type_rate'] ?? null);
            self::assertSame($quote->fields(), $order->fields());
            self::assertSame($mode !== null, array_key_exists('type_rate', $quote->fields()));
        }
    }

    /**
     * Callers that hydrate a quote from dynamic arguments can bypass static
     * type checks. Even after scalar conversion these inputs must fail.
     *
     * @param string|int $mode
     */
    #[TestWith([0])]
    #[TestWith([1])]
    #[TestWith(['0'])]
    #[TestWith(['1'])]
    public function testNumericRateChoicesCannotConstructAQuote(string|int $mode): void
    {
        $this->expectException(InputException::class);
        (new ReflectionClass(Input\Quote::class))->newInstanceArgs([
            'amount' => '10',
            'route' => Input\Route::id(3),
            'typeRate' => $mode,
        ]);
    }

    /**
     * A checkout form can offer only the two choices recognized by the
     * quote constructor. Other fields can continue using integer IDs.
     */
    public function testRateChoiceNamesAreIndependentOfNumericFormOptions(): void
    {
        $form = ['source' => 'rate', 'type' => 'enum', 'required' => false];
        $rate = Model\RouteCapabilityField::decode((object) (['key' => 'type_rate', 'allowed' => ['fixed', 'floating']] + $form));
        $city = Model\RouteCapabilityField::decode((object) (['key' => 'city_id', 'allowed' => [1, 2]] + $form));
        self::assertSame(['fixed', 'floating'], $rate->allowed);
        self::assertSame([1, 2], $city->allowed);
    }

    /**
     * Catalog records and capabilities share the same two choices. A display
     * instruction belongs to a specific fee and is independent of its sign.
     */
    public function testRouteAndCapabilitiesPreserveFeeTextAndAvailability(): void
    {
        $fields = [
            'default' => 'floating',
            'selectable' => true,
            'modes' => (object) [
                'floating' => (object) ['fee' => '-2%', 'is_displayed' => false],
                'fixed' => (object) ['fee' => '+10%', 'is_displayed' => true],
            ],
        ];
        $route = Model\ExchangeRouteRate::decode((object) ($fields + ['course' => null]));
        self::assertTrue($route->selectable);
        self::assertSame('floating', $route->default);
        self::assertNull($route->course);
        if ($route->modes === []) {
            self::fail('The selectable route lost its rate choices.');
        }
        self::assertSame('+10%', $route->modes['fixed']->fee);
        self::assertTrue($route->modes['fixed']->isDisplayed);
        self::assertSame('-2%', $route->modes['floating']->fee);
        self::assertFalse($route->modes['floating']->isDisplayed);

        $fees = ['selector_fees' => (object) ['mode' => 'single', 'title' => null, 'text' => null, 'options' => []]];
        $capabilities = Model\RouteCapabilitiesRate::decode((object) ($fields + $fees + ['description' => 'Choose your rate']));
        self::assertSame('Choose your rate', $capabilities->description);
        self::assertSame('single', $capabilities->selectorFees->mode);
        self::assertSame('floating', $capabilities->default);
        self::assertTrue($capabilities->selectable);
        self::assertSame('-2%', $capabilities->modes['floating']->fee ?? null);
        $partial = Model\RouteCapabilitiesRate::decode((object) $fees);
        self::assertNull($partial->modes);
        self::assertNull($partial->selectable);
        self::assertNull($partial->default);
        self::assertNull($partial->description);

        $rules = Model\RateRules::decode((object) ($fees + ['description' => 'Choose your rate']));
        self::assertSame($capabilities->description, $rules->description);
        self::assertNull(Model\RateRules::decode((object) ($fees + ['description' => null]))->description);
        self::assertNull(Model\RouteRateMode::decode((object) ['fee' => null, 'is_displayed' => false])->fee);
    }

    /**
     * An empty map is still a JSON object on the wire. A missing base price
     * can coexist with a selected mode and an available effective quote.
     */
    public function testEmptyModeObjectsAndUnavailableBaseRates(): void
    {
        $route = Model\ExchangeRouteRate::decode((object) [
            'default' => 'fixed', 'course' => '1.2500', 'selectable' => false, 'modes' => (object) [],
        ]);
        self::assertSame([], $route->modes);
        self::assertInstanceOf(stdClass::class, $route->raw->modes);
        $base = Model\ExchangeQuoteBaseRate::decode((object) [
            'available' => false, 'value' => null, 'display' => null, 'selected' => 'fixed', 'modes' => (object) [],
        ]);
        self::assertFalse($base->available);
        self::assertSame('fixed', $base->selected);
        self::assertSame([], $base->modes);
        self::assertNull($base->value);
        $rate = Model\ExchangeQuoteRate::decode((object) ['modes' => (object) []]);
        self::assertSame([], $rate->modes);
        self::assertNull($rate->value);
    }

    /**
     * Mode names index the customer-facing prices and the independent base
     * prices. The SDK must retain decimal precision and display text in both.
     */
    public function testQuoteRatesDecodeBothNamedPrices(): void
    {
        $fields = (object) [
            'value' => '1.20',
            'selected' => 'fixed',
            'modes' => (object) [
                'fixed' => (object) ['value' => '1.20', 'display' => '1 USD = 1.20 EUR'],
                'floating' => (object) ['value' => '1.197500000000000001', 'display' => '1 USD = 1.1975 EUR'],
            ],
        ];
        foreach ([Model\ExchangeQuoteRate::decode($fields), Model\ExchangeQuoteBaseRate::decode($fields)] as $rate) {
            self::assertSame('fixed', $rate->selected);
            if ($rate->modes === []) {
                self::fail('The quoted prices lost their named rate choices.');
            }
            self::assertSame('1 USD = 1.20 EUR', $rate->modes['fixed']->display);
            self::assertSame('1.197500000000000001', $rate->modes['floating']->value);
        }
    }

    /**
     * Invalid rate data invalidates the response even when another section
     * contains a usable price. No missing property should imply a default.
     *
     * @param class-string<Record> $model
     * @param array<string, mixed> $fields
     */
    #[DataProvider('invalidRates')]
    public function testInvalidRatesAreRejected(string $model, array $fields): void
    {
        $this->expectException(ProtocolException::class);
        $model::decode((object) $fields);
    }

    /**
     * Supplies invalid map shapes, unknown names and invalid nested values.
     * Include each parent record so strict mode checks also apply to a partial
     * capability response and an independent base calculation.
     *
     * @return iterable<string, array{class-string<Record>, array<string, mixed>}>
     */
    public static function invalidRates(): iterable
    {
        $route = ['default' => 'fixed', 'course' => null, 'selectable' => false, 'modes' => (object) []];
        $fees = ['selector_fees' => (object) ['mode' => 'single', 'title' => null, 'text' => null, 'options' => []]];
        $price = (object) ['value' => '1.00', 'display' => '1 USD = 1 EUR'];
        $fee = (object) ['fee' => null, 'is_displayed' => false];
        foreach ([0, 1, '0', '1'] as $key => $option) {
            yield 'numeric rate field '.$key => [Model\RouteCapabilityField::class, [
                'key' => 'type_rate', 'allowed' => [$option], 'source' => 'rate', 'required' => false, 'type' => 'enum',
            ]];
        }
        foreach (['is_type_rate', 'default_type_rate', 'type'] as $key) {
            yield 'unexpected route field '.$key => [Model\ExchangeRouteRate::class, [$key => 1] + $route];
        }
        $selector = ['mode' => 'multi', 'options' => [], 'title' => null, 'text' => null];
        foreach (['title', 'text'] as $key) {
            $missing = $selector;
            unset($missing[$key]);
            yield 'missing fee group '.$key => [Model\FeeSelection::class, $missing];
        }
        foreach ([Model\ExchangeSelectorFees::class, Model\FeeSelection::class] as $model) {
            yield $model.' unknown selection mode' => [$model, ['mode' => 'multiple'] + $selector];
        }
        yield 'incorrect amount side' => [Model\OperationRules::class, ['amount_side' => 'receive']];
        yield 'incorrect quote source' => [Model\ExchangeQuoteRate::class, ['source' => 'direction', 'modes' => (object) []]];
        yield 'incorrect base source' => [Model\ExchangeQuoteBaseRate::class, ['source' => 'calculation', 'modes' => (object) []]];
        yield 'null quote display' => [Model\ExchangeQuoteRate::class, ['display' => null, 'modes' => (object) []]];
        foreach (['available', 'source', 'note'] as $key) {
            yield 'null base '.$key => [Model\ExchangeQuoteBaseRate::class, [$key => null, 'modes' => (object) []]];
        }
        yield 'invalid contract description' => [Model\RateRules::class, ['description' => 1] + $fees];
        yield 'null quote value' => [Model\ExchangeQuoteRate::class, ['value' => null, 'modes' => (object) []]];
        foreach (array_keys($route) as $key) {
            $missing = $route;
            unset($missing[$key]);
            yield 'missing route '.$key => [Model\ExchangeRouteRate::class, $missing];
        }
        foreach ([Model\ExchangeRouteRate::class => $route, Model\RouteCapabilitiesRate::class => $fees] as $model => $fields) {
            yield $model.' numeric default' => [$model, ['default' => 0] + $fields];
            yield $model.' invalid mode' => [$model, ['default' => '1'] + $fields];
            yield $model.' numeric selectable' => [$model, ['selectable' => 0] + $fields];
            yield $model.' mode list' => [$model, ['modes' => []] + $fields];
            yield $model.' missing choice' => [$model, ['selectable' => true, 'modes' => (object) ['fixed' => $fee]] + $fields];
            foreach ([
                'fee type' => ['fee' => 10, 'is_displayed' => false],
                'missing fee' => ['is_displayed' => false],
                'display flag' => ['fee' => null, 'is_displayed' => 1],
                'extra fee field' => ['fee' => null, 'is_displayed' => false, 'other' => true],
            ] as $name => $invalid) {
                yield $model.' '.$name => [$model, [
                    'selectable' => true, 'modes' => (object) ['fixed' => (object) $invalid, 'floating' => $fee],
                ] + $fields];
            }
        }
        yield 'selectable route without modes' => [Model\ExchangeRouteRate::class, ['selectable' => true] + $route];
        yield 'invalid description' => [Model\RouteCapabilitiesRate::class, ['description' => 1] + $fees];
        foreach ([Model\ExchangeQuoteRate::class, Model\ExchangeQuoteBaseRate::class] as $model) {
            $fields = ['value' => '1.00', 'modes' => (object) []];
            yield $model.' missing map' => [$model, ['value' => '1.00']];
            yield $model.' old selection' => [$model, ['selected' => '0'] + $fields];
            foreach ([
                'list' => [],
                'null' => null,
                'single choice' => (object) ['fixed' => $price],
                'extra choice' => (object) ['fixed' => $price, 'floating' => $price, 'other' => $price],
                'numeric names' => (object) ['0' => $price, '1' => $price],
                'invalid value' => (object) ['fixed' => $price, 'floating' => (object) ['value' => 1, 'display' => 'one']],
                'missing display' => (object) ['fixed' => $price, 'floating' => (object) ['value' => '1.00']],
                'extra price field' => (object) ['fixed' => $price, 'floating' => (object) (['other' => true] + (array) $price)],
                'numeric type' => (object) ['fixed' => $price, 'floating' => (object) (['type_rate' => 1] + (array) $price)],
            ] as $name => $invalid) {
                yield $model.' '.$name => [$model, ['modes' => $invalid] + $fields];
            }
        }
    }
}
