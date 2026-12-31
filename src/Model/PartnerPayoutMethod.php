<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the wallet requirements, precision and charges of an available
 * withdrawal method.
 *
 * Preview the amount before requesting a payout.
 *
 * @see PayoutMethods
 */
final readonly class PartnerPayoutMethod extends Record
{
    public int $currencyId;

    public string $payment;

    public string $code;

    public string $designation;

    public int $precision;

    public PartnerPayoutMethodWallet $wallet;

    public PayoutFees $fees;

    /**
     * Binds the wallet constraints and fee schedule to the method selected by
     * currency_id.
     *
     * The integer precision belongs to this destination and is read independently of the
     * partner balance precision.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->currencyId = Value::integer($raw->currency_id ?? null);
        $this->payment = Value::text($raw->payment ?? null);
        $this->code = Value::text($raw->code ?? null);
        $this->designation = Value::text($raw->designation ?? null);
        $this->precision = Value::integer($raw->precision ?? null);
        $this->wallet = PartnerPayoutMethodWallet::decode($raw->wallet ?? null);
        $this->fees = PayoutFees::decode($raw->fees ?? null);
    }
}
