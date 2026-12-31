<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Tracks a withdrawal request through verification, payment or rejection.
 *
 * Preserve its ID to reconcile an uncertain response before retrying.
 *
 * @see PayoutDetails
 * @see PayoutResult
 * @see \IEXExchanger\Sdk\Resources\Payouts::list()
 */
final readonly class PartnerPayout extends Record
{
    public int $id;

    public string $status;

    public PartnerPayoutAmount $amount;

    public ?PartnerPayoutCurrency $currency;

    public ?string $wallet;

    public ?string $reason;

    public ?string $createdAt;

    public ?string $verifiedAt;

    public ?string $updatedAt;

    public ?string $rejectedAt;

    /**
     * Decodes the amount independently of the nullable destination currency and wallet.
     *
     * The record requires a created_at field even when null, while later decisions may
     * omit their timestamps.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->status = Value::text($raw->status ?? null);
        $this->amount = PartnerPayoutAmount::decode($raw->amount ?? null);
        $this->currency = Value::nullable($raw, 'currency', PartnerPayoutCurrency::decode(...));
        $this->wallet = Value::nullable($raw, 'wallet', Value::text(...));
        $this->reason = isset($raw->reason) ? Value::text($raw->reason) : null;
        $this->createdAt = Value::nullable($raw, 'created_at', Value::text(...));
        $this->verifiedAt = isset($raw->verified_at) ? Value::text($raw->verified_at) : null;
        $this->updatedAt = isset($raw->updated_at) ? Value::text($raw->updated_at) : null;
        $this->rejectedAt = isset($raw->rejected_at) ? Value::text($raw->rejected_at) : null;
    }
}
