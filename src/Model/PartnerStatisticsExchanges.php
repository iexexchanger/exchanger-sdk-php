<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Reports bonus-bearing orders over time.
 *
 * Inspect the per-currency totals before presenting aggregate earnings.
 *
 * @see PartnerStatistics
 */
final readonly class PartnerStatisticsExchanges extends Record
{
    public int $bonusOrders;

    public int $bonusOrdersInCurrency;

    public ?string $currency;

    public string $totalBonus;

    public string $avgBonus;

    /**
     * @var list<PartnerBonusCurrencySummary>
     */
    public array $byCurrency;

    public ?string $firstBonusAt;

    public ?string $lastBonusAt;

    /**
     * Distinguishes bonus_orders from the subset counted by bonus_orders_in_currency.
     *
     * Each by_currency row carries its own accrual count, while the reported total and
     * average retain their decimal strings.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->bonusOrders = Value::integer($raw->bonus_orders ?? null);
        $this->bonusOrdersInCurrency = Value::integer($raw->bonus_orders_in_currency ?? null);
        $this->currency = isset($raw->currency) ? Value::text($raw->currency) : null;
        $this->totalBonus = Value::text($raw->total_bonus ?? null);
        $this->avgBonus = Value::text($raw->avg_bonus ?? null);
        $this->byCurrency = Value::items($raw->by_currency ?? null, PartnerBonusCurrencySummary::decode(...));
        $this->firstBonusAt = isset($raw->first_bonus_at) ? Value::text($raw->first_bonus_at) : null;
        $this->lastBonusAt = isset($raw->last_bonus_at) ? Value::text($raw->last_bonus_at) : null;
    }
}
