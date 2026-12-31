<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Records a referral ledger entry, including any reversal reference.
 *
 * Account for reversals when reconciling previously credited rewards.
 *
 * @see \IEXExchanger\Sdk\Resources\Partners::exchanges()
 */
final readonly class PartnerExchange extends Record
{
    public int $id;

    public string $status;

    public bool $isReversal;

    public ?int $reversalOfId;

    public PartnerExchangeBonus $bonus;

    public ?PartnerExchangeOrder $order;

    public ?PartnerExchangeClient $client;

    public ?string $availableAt;

    public ?string $confirmedAt;

    public ?string $reversedAt;

    public ?string $createdAt;

    /**
     * Builds the bonus record independently of the nullable order and client references.
     *
     * The is_reversal flag must be a boolean because the presence of a reversal_of_id
     * alone cannot describe every ledger entry.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->status = Value::text($raw->status ?? null);
        $this->isReversal = Value::flag($raw->is_reversal ?? null);
        $this->reversalOfId = Value::nullable($raw, 'reversal_of_id', Value::integer(...));
        $this->bonus = PartnerExchangeBonus::decode($raw->bonus ?? null);
        $this->order = Value::nullable($raw, 'order', PartnerExchangeOrder::decode(...));
        $this->client = Value::nullable($raw, 'client', PartnerExchangeClient::decode(...));
        $this->availableAt = Value::nullable($raw, 'available_at', Value::text(...));
        $this->confirmedAt = Value::nullable($raw, 'confirmed_at', Value::text(...));
        $this->reversedAt = Value::nullable($raw, 'reversed_at', Value::text(...));
        $this->createdAt = Value::nullable($raw, 'created_at', Value::text(...));
    }
}
