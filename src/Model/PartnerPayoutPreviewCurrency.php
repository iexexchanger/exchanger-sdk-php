<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the payment system and currency used to calculate a withdrawal preview.
 *
 * Submit the same currency ID when accepting it.
 *
 * @see PartnerPayoutPreview
 */
final readonly class PartnerPayoutPreviewCurrency extends Record
{
    public int $id;

    public string $code;

    public ?string $payment;

    public ?string $designation;

    /**
     * Requires a numeric id and a textual code for the destination used in the
     * calculation.
     *
     * The payment and designation labels may be null without losing the identity of the
     * selected currency.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->code = Value::text($raw->code ?? null);
        $this->payment = isset($raw->payment) ? Value::text($raw->payment) : null;
        $this->designation = isset($raw->designation) ? Value::text($raw->designation) : null;
    }
}
