<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Pairs one withdrawal with its confirmation requirement.
 *
 * Inspect the payout state before displaying the next action.
 *
 * @see \IEXExchanger\Sdk\Resources\Payouts::get()
 */
final readonly class PayoutDetails extends Record
{
    public PartnerPayout $payout;

    public bool $confirmationRequired;

    /**
     * Decodes the stored withdrawal and its confirmation policy from separate response
     * fields.
     *
     * The required confirmation_required boolean prevents the client from inferring a
     * policy from the payout's current status.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->payout = PartnerPayout::decode($raw->payout ?? null);
        $this->confirmationRequired = Value::flag($raw->confirmation_required ?? null);
    }
}
