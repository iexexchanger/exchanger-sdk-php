<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Groups paid and pending withdrawals by currency.
 *
 * Keep each group independent when reporting balances.
 *
 * @see PartnerPayoutStatistics
 */
final readonly class PartnerPayoutCurrencySummary extends Record
{
    public ?string $currency;

    public string $paidAmount;

    public string $pendingAmount;

    /**
     * Collects paid_amount and pending_amount without folding unsettled funds into the
     * paid total.
     *
     * The currency field allows an explicit null so a group can be represented even
     * without a currency label.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->currency = Value::nullable($raw, 'currency', Value::text(...));
        $this->paidAmount = Value::text($raw->paid_amount ?? null);
        $this->pendingAmount = Value::text($raw->pending_amount ?? null);
    }
}
