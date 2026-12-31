<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Estimates the destination amount and fees before a withdrawal.
 *
 * Check whether the request will require an additional confirmation.
 *
 * @see \IEXExchanger\Sdk\Resources\Payouts::preview()
 */
final readonly class PartnerPayoutPreview extends Record
{
    public PartnerPayoutAmount $amount;

    public PartnerPayoutPreviewCurrency $currency;

    public PayoutFees $fees;

    public int $precision;

    public bool $confirmationRequired;

    public string $calculatedAt;

    /**
     * Combines the calculated amounts, destination currency and fees with the server's
     * calculation time.
     *
     * The confirmation_required flag must be explicit because the fee calculation alone
     * gives no indication of the next step.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->amount = PartnerPayoutAmount::decode($raw->amount ?? null);
        $this->currency = PartnerPayoutPreviewCurrency::decode($raw->currency ?? null);
        $this->fees = PayoutFees::decode($raw->fees ?? null);
        $this->precision = Value::integer($raw->precision ?? null);
        $this->confirmationRequired = Value::flag($raw->confirmation_required ?? null);
        $this->calculatedAt = Value::text($raw->calculated_at ?? null);
    }
}
