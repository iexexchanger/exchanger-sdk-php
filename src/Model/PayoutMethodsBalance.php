<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Compares the available partner balance with the minimum withdrawal.
 *
 * A positive balance alone does not establish payout eligibility.
 *
 * @see PayoutMethods
 */
final readonly class PayoutMethodsBalance extends Record
{
    public string $available;

    public string $currency;

    public string $minimumPayout;

    public bool $canRequest;

    public int $precision;

    /**
     * Preserves the available amount and minimum_payout alongside the reported currency
     * and precision.
     *
     * The can_request decision is a required boolean because comparing the two amount
     * strings alone cannot establish eligibility.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->available = Value::text($raw->available ?? null);
        $this->currency = Value::text($raw->currency ?? null);
        $this->minimumPayout = Value::text($raw->minimum_payout ?? null);
        $this->canRequest = Value::flag($raw->can_request ?? null);
        $this->precision = Value::integer($raw->precision ?? null);
    }
}
