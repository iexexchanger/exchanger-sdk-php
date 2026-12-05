<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Records one provider event in the order payment timeline.
 *
 * State is left as the server supplied it so newly introduced states remain visible.
 */
final readonly class PaymentTimelineItem
{
    /**
     * Stores a timeline event and its optional numeric provider status.
     *
     * @param string $key
     * @param int|null $statusValue
     * @param string $state
     * @param string|null $occurredAt
     */
    public function __construct(
        public string $key,
        public ?int $statusValue,
        public string $state,
        public ?string $occurredAt,
    ) {
    }

    /**
     * Validates one timeline entry without normalizing provider identifiers.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $item = ExchangePayload::object($payload, $metadata);

        return new self(
            key: ExchangePayload::string($item->key ?? null, 'key', $metadata),
            statusValue: ExchangePayload::nullableInteger($item->status_value ?? null, 'status_value', $metadata),
            state: ExchangePayload::string($item->state ?? null, 'state', $metadata),
            occurredAt: ExchangePayload::nullableString($item->occurred_at ?? null, 'occurred_at', $metadata),
        );
    }
}
