<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Reports withdrawal counts and amounts grouped by settlement state.
 *
 * Inspect the currency breakdown for multi-currency programs.
 *
 * @see PartnerStatistics
 */
final readonly class PartnerPayoutStatistics extends Record
{
    public int $total;

    public int $paid;

    public int $pending;

    public int $rejected;

    public string $paidAmount;

    public string $pendingAmount;

    public ?string $paidCurrency;

    public ?string $pendingCurrency;

    /**
     * @var list<PartnerPayoutCurrencySummary>
     */
    public array $byCurrency;

    /**
     * Maps each by_currency entry to its own paid and pending totals alongside the
     * aggregate counts.
     *
     * The paid_currency and pending_currency fields are independently nullable because
     * each aggregate has its own denomination.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->total = Value::integer($raw->total ?? null);
        $this->paid = Value::integer($raw->paid ?? null);
        $this->pending = Value::integer($raw->pending ?? null);
        $this->rejected = Value::integer($raw->rejected ?? null);
        $this->paidAmount = Value::text($raw->paid_amount ?? null);
        $this->pendingAmount = Value::text($raw->pending_amount ?? null);
        $this->paidCurrency = Value::nullable($raw, 'paid_currency', Value::text(...));
        $this->pendingCurrency = Value::nullable($raw, 'pending_currency', Value::text(...));
        $this->byCurrency = Value::items($raw->by_currency ?? null, PartnerPayoutCurrencySummary::decode(...));
    }
}
