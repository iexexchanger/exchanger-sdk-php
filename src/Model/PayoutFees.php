<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Separates the percentage and fixed fee components of a withdrawal.
 *
 * Read the calculated preview before showing the final terms.
 *
 * @see PartnerPayoutMethod
 * @see PartnerPayoutPreview
 */
final readonly class PayoutFees extends Record
{
    public string $percent;

    public string $fixed;

    /**
     * Reads percent and fixed using the shared fee format for withdrawal methods and
     * previews.
     *
     * Both components must arrive as text so a zero charge remains distinguishable from
     * a missing term.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->percent = Value::text($raw->percent ?? null);
        $this->fixed = Value::text($raw->fixed ?? null);
    }
}
