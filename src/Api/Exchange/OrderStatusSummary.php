<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Provides the compact order state intended for polling.
 */
final readonly class OrderStatusSummary
{
    /**
     * Stores the identifiers, published order state and last update time.
     *
     * @param OrderIdentity $order
     * @param OrderState $status
     * @param string|null $updatedAt
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public OrderIdentity $order,
        public OrderState $status,
        public ?string $updatedAt,
        public stdClass $wire,
    ) {
    }

    /**
     * Decodes the exchanger's result and validates the stable wire fields.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $payload = ExchangePayload::object($payload, $metadata);

        return new self(
            order: OrderIdentity::fromPayload($payload->order ?? null, $metadata),
            status: OrderState::fromPayload($payload->status ?? null, $metadata),
            updatedAt: ExchangePayload::nullableString($payload->updated_at ?? null, 'updated_at', $metadata),
            wire: $payload,
        );
    }
}
