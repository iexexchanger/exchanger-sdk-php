<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Reports the reward percentage and calculated amount for a qualifying exchange.
 *
 * Use the supplied currency for the recorded credit.
 *
 * @see PartnerExchange
 */
final readonly class PartnerExchangeBonus extends Record
{
    public string $amount;

    public ?string $currency;

    public string $percent;

    /**
     * Preserves the exact spelling of both amount and percent for the credited reward.
     *
     * An absent currency remains null to avoid assigning the partner's balance currency
     * to a different transaction.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->amount = Value::text($raw->amount ?? null);
        $this->currency = isset($raw->currency) ? Value::text($raw->currency) : null;
        $this->percent = Value::text($raw->percent ?? null);
    }
}
