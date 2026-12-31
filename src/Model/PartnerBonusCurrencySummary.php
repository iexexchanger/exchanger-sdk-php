<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Groups confirmed referral earnings for one currency.
 *
 * Avoid combining totals from different currency groups without a conversion.
 *
 * @see PartnerStatisticsExchanges
 */
final readonly class PartnerBonusCurrencySummary extends Record
{
    public ?string $currency;

    public string $bonusSum;

    public int $confirmedAccruals;

    /**
     * Associates the bonus_sum string with the integer count of confirmed_accruals.
     *
     * An explicit null currency preserves a group whose denomination the server did not
     * identify.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->currency = Value::nullable($raw, 'currency', Value::text(...));
        $this->bonusSum = Value::text($raw->bonus_sum ?? null);
        $this->confirmedAccruals = Value::integer($raw->confirmed_accruals ?? null);
    }
}
