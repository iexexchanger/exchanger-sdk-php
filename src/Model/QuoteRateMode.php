<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\RateModes;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Holds the price calculated for one named mode. Use the original value for
 * comparisons and the server's formatted text when displaying the rate.
 *
 * @see ExchangeQuoteRate
 * @see ExchangeQuoteBaseRate
 */
final readonly class QuoteRateMode extends Record
{
    public string $value;

    public string $display;

    /**
     * Reads both strings exactly as received, without parsing the display
     * label or allowing a nested number to override the enclosing mode key.
     *
     * @param stdClass $raw
     * @throws ProtocolException If the price is malformed or includes unexpected fields.
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        RateModes::checkFields($raw, 'value', 'display');
        $this->value = Value::text($raw->value ?? null);
        $this->display = Value::text($raw->display ?? null);
    }
}
