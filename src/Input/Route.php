<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Internal\Redacted;
use JsonSerializable;
use SensitiveParameter;

/**
 * A single route identifier or a complete pair of payment currencies.
 * Each side can be selected independently by integer ID or literal code.
 */
final readonly class Route implements JsonSerializable
{
    use Redacted;

    /**
     * Keeps partially specified selectors out of quote and lookup requests.
     *
     * @param array<string, string|int> $values
     */
    private function __construct(#[SensitiveParameter] private array $values)
    {
    }

    /**
     * Selects a route by the identifier returned by catalog discovery.
     *
     * @param int $routeId Numeric identifier of the direction selected in the catalog.
     * @return self An explicit route selector with no currency selectors.
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException When the route ID is zero or negative.
     */
    public static function id(int $routeId): self
    {
        return new self(['route_id' => Guard::positive($routeId)]);
    }

    /**
     * Selects both currency sides without casting numeric-looking codes.
     *
     * @param string|int $from Currency code or numeric ID on the sending side.
     * @param string|int $to Currency code or numeric ID on the receiving side.
     * @return self A complete from/to selection, preserving the type of each side.
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException If a code is blank or exceeds 64 characters, or an ID is not positive.
     */
    public static function pair(#[SensitiveParameter] string|int $from, #[SensitiveParameter] string|int $to): self
    {
        $fields = [];
        foreach (['from' => $from, 'to' => $to] as $side => $value) {
            if (is_int($value)) {
                $fields[$side.'_currency_id'] = Guard::positive($value);
            } else {
                $fields[$side] = Guard::text($value, 64);
            }
        }

        return new self($fields);
    }

    /**
     * Provides identical selectors for the query string and pricing payload.
     *
     * @return array<string, string|int>
     */
    public function parameters(): array
    {
        return $this->values;
    }
}
