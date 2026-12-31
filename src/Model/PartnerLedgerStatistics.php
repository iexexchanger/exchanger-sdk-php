<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Summarizes lifetime accruals and withdrawals, including the referral component.
 *
 * These totals can include funds already paid out.
 *
 * @see PartnerStatistics
 */
final readonly class PartnerLedgerStatistics extends Record
{
    public string $referralTotalEarned;

    public string $referralTotalWithdrawn;

    public string $totalEarned;

    public string $totalWithdrawn;

    /**
     * Reads the referral subtotals alongside the corresponding account-wide earnings and
     * withdrawals.
     *
     * All four totals remain strings so their precision survives comparison with the
     * original ledger.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->referralTotalEarned = Value::text($raw->referral_total_earned ?? null);
        $this->referralTotalWithdrawn = Value::text($raw->referral_total_withdrawn ?? null);
        $this->totalEarned = Value::text($raw->total_earned ?? null);
        $this->totalWithdrawn = Value::text($raw->total_withdrawn ?? null);
    }
}
