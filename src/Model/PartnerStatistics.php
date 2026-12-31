<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Combines referral activity, bonus exchanges, payouts and ledger totals.
 *
 * Each section has its own currency and counting rules.
 *
 * @see PartnerAccount
 * @see PartnerTotals
 */
final readonly class PartnerStatistics extends Record
{
    public PartnerStatisticsReferrals $referrals;

    public PartnerStatisticsExchanges $exchanges;

    public PartnerPayoutStatistics $payouts;

    public PartnerLedgerStatistics $ledger;

    /**
     * Decodes referral and exchange activity separately from the payout and ledger
     * sections.
     *
     * The ledger block is required because lifetime credits and withdrawals cannot be
     * reconstructed from the activity counts.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->referrals = PartnerStatisticsReferrals::decode($raw->referrals ?? null);
        $this->exchanges = PartnerStatisticsExchanges::decode($raw->exchanges ?? null);
        $this->payouts = PartnerPayoutStatistics::decode($raw->payouts ?? null);
        $this->ledger = PartnerLedgerStatistics::decode($raw->ledger ?? null);
    }
}
