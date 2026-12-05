<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes a referred client and related order counters when visible.
 */
final readonly class PartnerReferral
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param PartnerReferralClient|null $client
     * @param PartnerReferralOrders $orders
     * @param string|null $createdAt
     */
    public function __construct(
        public int $id,
        public ?PartnerReferralClient $client,
        public PartnerReferralOrders $orders,
        public ?string $createdAt,
    ) {
    }

    /**
     * Decodes the result without interpreting server-owned identifiers or presentation values.
     *
     * @internal
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            id: $payload->integer('id'),
            client: $payload->value('client') === null
                ? null
                : PartnerReferralClient::fromPayload($payload->value('client'), $metadata),
            orders: PartnerReferralOrders::fromPayload($payload->value('orders'), $metadata),
            createdAt: $payload->nullableString('created_at'),
        );
    }
}
