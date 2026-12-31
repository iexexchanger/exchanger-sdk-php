<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Associates one referred account with its order activity and referral date.
 *
 * Use the referral ID for stable pagination and reconciliation.
 *
 * @see \IEXExchanger\Sdk\Resources\Partners::referrals()
 */
final readonly class PartnerReferral extends Record
{
    public int $id;

    public ?PartnerReferralClient $client;

    public PartnerReferralOrders $orders;

    public ?string $createdAt;

    /**
     * Links the referral ID to its order counters even when the client field is
     * explicitly null.
     *
     * A missing orders section fails decoding because it cannot establish that the
     * customer has no orders.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->client = Value::nullable($raw, 'client', PartnerReferralClient::decode(...));
        $this->orders = PartnerReferralOrders::decode($raw->orders ?? null);
        $this->createdAt = Value::nullable($raw, 'created_at', Value::text(...));
    }
}
