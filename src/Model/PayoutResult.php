<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Reports the accepted withdrawal and any remaining confirmation step.
 *
 * Store the payout ID alongside the operation key to reconcile retries.
 *
 * @see \IEXExchanger\Sdk\Resources\Payouts::request()
 */
final readonly class PayoutResult extends Record
{
    public PartnerPayout $payout;

    public bool $confirmationRequired;

    public bool $replayed;

    /**
     * Constructs the accepted payout together with the server's explicit replay
     * decision.
     *
     * The replayed and confirmation_required flags remain independent so a repeated
     * result can still carry a pending confirmation.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->payout = PartnerPayout::decode($raw->payout ?? null);
        $this->confirmationRequired = Value::flag($raw->confirmation_required ?? null);
        $this->replayed = Value::flag($raw->replayed ?? null);
    }
}
