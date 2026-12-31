<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Estimates current charges from billable units and their price.
 *
 * Preserve the reported currency and exact decimal values when displaying this
 * estimate.
 *
 * @see UsageSummary
 */
final readonly class UsageSummaryBilling extends Record
{
    public ?string $currency;

    public ?string $unitPrice;

    public ?int $billableUnits;

    public ?string $estimatedAmount;

    /**
     * Keeps unit_price and estimated_amount as the exact strings provided for the
     * billing currency.
     *
     * The optional billable_units value must be an integer and is never derived by
     * dividing the two monetary values.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->currency = isset($raw->currency) ? Value::text($raw->currency) : null;
        $this->unitPrice = isset($raw->unit_price) ? Value::text($raw->unit_price) : null;
        $this->billableUnits = isset($raw->billable_units) ? Value::integer($raw->billable_units) : null;
        $this->estimatedAmount = isset($raw->estimated_amount) ? Value::text($raw->estimated_amount) : null;
    }
}
