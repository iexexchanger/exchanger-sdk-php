<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Represents a referral accrual or reversal, with its own lifecycle dates and optional historical order and client.
 */
final readonly class PartnerExchange
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param string $status
     * @param bool $reversal
     * @param int|null $reversalOfId
     * @param PartnerBonus $bonus
     * @param PartnerExchangeOrder|null $order
     * @param PartnerExchangeClient|null $client
     * @param string|null $availableAt
     * @param string|null $confirmedAt
     * @param string|null $reversedAt
     * @param string|null $createdAt
     */
    public function __construct(
        public int $id,
        public string $status,
        public bool $reversal,
        public ?int $reversalOfId,
        public PartnerBonus $bonus,
        public ?PartnerExchangeOrder $order,
        public ?PartnerExchangeClient $client,
        public ?string $availableAt,
        public ?string $confirmedAt,
        public ?string $reversedAt,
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
            status: $payload->string('status'),
            reversal: $payload->boolean('is_reversal'),
            reversalOfId: $payload->nullableInteger('reversal_of_id'),
            bonus: PartnerBonus::fromPayload($payload->value('bonus'), $metadata),
            order: $payload->value('order') === null
                ? null
                : PartnerExchangeOrder::fromPayload($payload->value('order'), $metadata),
            client: $payload->value('client') === null
                ? null
                : PartnerExchangeClient::fromPayload($payload->value('client'), $metadata),
            availableAt: $payload->nullableString('available_at'),
            confirmedAt: $payload->nullableString('confirmed_at'),
            reversedAt: $payload->nullableString('reversed_at'),
            createdAt: $payload->nullableString('created_at'),
        );
    }
}
