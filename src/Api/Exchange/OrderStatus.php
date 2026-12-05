<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Pairs the status returned by the status endpoint with the corresponding order.
 */
final readonly class OrderStatus
{
    /**
     * Stores the reported status and order from the same API response.
     *
     * @param OrderState $status
     * @param Order $order
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public OrderState $status,
        public Order $order,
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
            status: OrderState::fromPayload($payload->status ?? null, $metadata),
            order: Order::fromPayload($payload->order ?? null, $metadata),
            wire: $payload,
        );
    }
}
