<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Returns the partner's statistics together with the balance at the time of the
 * request.
 *
 * Query again after a payout changes the available amount.
 *
 * @see \IEXExchanger\Sdk\Resources\Partners::statistics()
 */
final readonly class PartnerTotals extends Record
{
    public PartnerBalance $balance;

    public PartnerStatistics $statistics;

    /**
     * Pairs a decoded balance with the statistics returned by the same report.
     *
     * A missing balance fails construction because the ledger totals do not determine
     * how much is currently on hold.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->balance = PartnerBalance::decode($raw->balance ?? null);
        $this->statistics = PartnerStatistics::decode($raw->statistics ?? null);
    }
}
