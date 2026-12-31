<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Separates available funds from amounts on hold in the reported balance currency.
 *
 * Only the available portion can contribute to a payout.
 *
 * @see Client
 * @see PartnerAccount
 * @see PartnerTotals
 */
final readonly class PartnerBalance extends Record
{
    public string $available;

    public string $hold;

    public string $currency;

    /**
     * Reads available and hold as separate strings in the currency named by the
     * response.
     *
     * Both amounts are required so a missing balance component cannot silently become
     * zero.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->available = Value::text($raw->available ?? null);
        $this->hold = Value::text($raw->hold ?? null);
        $this->currency = Value::text($raw->currency ?? null);
    }
}
