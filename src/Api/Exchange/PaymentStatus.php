<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Separates a client payment claim from the provider-confirmed payment state.
 */
final readonly class PaymentStatus
{
    /**
     * Stores the independent payment flags and the provider event timeline.
     *
     * @param OrderIdentity $order
     * @param bool $checking
     * @param bool $providerConfirmed
     * @param string|null $providerConfirmedAt
     * @param ProviderPaymentStatus|null $currentStatus
     * @param list<PaymentTimelineItem> $timeline
     * @param bool $timelineTruncated
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public OrderIdentity $order,
        public bool $checking,
        public bool $providerConfirmed,
        public ?string $providerConfirmedAt,
        public ?ProviderPaymentStatus $currentStatus,
        public array $timeline,
        public bool $timelineTruncated,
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
        $payment = ExchangePayload::object($payload->payment ?? null, $metadata);

        return new self(
            order: OrderIdentity::fromPayload($payload->order ?? null, $metadata),
            checking: ExchangePayload::boolean($payment->checking ?? null, 'checking', $metadata),
            providerConfirmed: ExchangePayload::boolean($payment->provider_confirmed ?? null, 'provider_confirmed', $metadata),
            providerConfirmedAt: ExchangePayload::nullableString($payment->provider_confirmed_at ?? null, 'provider_confirmed_at', $metadata),
            currentStatus: ($payment->current_status ?? null) === null
                ? null
                : ProviderPaymentStatus::fromPayload($payment->current_status, $metadata),
            timeline: ExchangePayload::mapList($payment->timeline ?? null, $metadata, PaymentTimelineItem::fromPayload(...)),
            timelineTruncated: ExchangePayload::boolean($payment->timeline_truncated ?? null, 'timeline_truncated', $metadata),
            wire: $payload,
        );
    }
}
