<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Pairs the requested payout amount with its value in the accounting currency.
 *
 * Keep both strings at their original precision.
 *
 * @see PartnerPayout
 * @see PartnerPayoutPreview
 */
final readonly class PartnerPayoutAmount extends Record
{
    public string $requested;

    public string $base;

    public string $baseCurrency;

    /**
     * Reads requested and base from the same payout calculation without converting
     * either string to a float.
     *
     * The required base_currency identifies the units of the accounting amount in both
     * previews and recorded payouts.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->requested = Value::amount($raw->requested ?? null);
        $this->base = Value::amount($raw->base ?? null);
        $this->baseCurrency = Value::text($raw->base_currency ?? null);
    }
}
