<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Counts referred customers, those who earned a bonus and recent active accounts.
 *
 * The recent activity window is thirty days.
 *
 * @see PartnerStatistics
 */
final readonly class PartnerStatisticsReferrals extends Record
{
    public int $total;

    public int $withBonusOrders;

    public int $activeLast30Days;

    /**
     * Reads three integer counters for the full referral population, customers with
     * bonus orders and recent activity.
     *
     * The active_last_30_days count comes directly from the reporting window and cannot
     * be inferred from the bonus count.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->total = Value::integer($raw->total ?? null);
        $this->withBonusOrders = Value::integer($raw->with_bonus_orders ?? null);
        $this->activeLast30Days = Value::integer($raw->active_last_30_days ?? null);
    }
}
