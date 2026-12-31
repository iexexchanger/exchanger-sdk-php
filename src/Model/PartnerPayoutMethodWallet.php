<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the wallet format and accepted length of a payout destination.
 *
 * Apply the mask when collecting the customer's address.
 *
 * @see PartnerPayoutMethod
 */
final readonly class PartnerPayoutMethodWallet extends Record
{
    public string $mask;

    public int $minLength;

    public int $maxLength;

    /**
     * Reads the mask as supplied by the withdrawal method and both length bounds as
     * integers.
     *
     * Keeping min_length and max_length separate avoids deriving wallet length from the
     * mask's display characters.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->mask = Value::text($raw->mask ?? null);
        $this->minLength = Value::integer($raw->min_length ?? null);
        $this->maxLength = Value::integer($raw->max_length ?? null);
    }
}
