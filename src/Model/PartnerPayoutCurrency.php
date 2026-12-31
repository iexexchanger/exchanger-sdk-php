<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the destination currency of an existing payout.
 *
 * Optional details can be absent when the catalog entry is no longer available.
 *
 * @see PartnerPayout
 */
final readonly class PartnerPayoutCurrency extends Record
{
    public ?int $id;

    public ?string $payment;

    public ?string $code;

    public ?string $designation;

    /**
     * Accepts a partial destination description from a stored withdrawal.
     *
     * An absent id remains null so an incomplete currency record cannot introduce a
     * fictitious numeric identifier.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = isset($raw->id) ? Value::integer($raw->id) : null;
        $this->payment = isset($raw->payment) ? Value::text($raw->payment) : null;
        $this->code = isset($raw->code) ? Value::text($raw->code) : null;
        $this->designation = isset($raw->designation) ? Value::text($raw->designation) : null;
    }
}
