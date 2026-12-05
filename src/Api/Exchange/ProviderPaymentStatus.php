<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Describes the latest payment status reported by the provider for an order.
 *
 * The key and timestamp retain the provider's original values; callers should
 * not infer confirmation from this status instead of the separate confirmation flag.
 */
final readonly class ProviderPaymentStatus
{
    /**
     * Stores the provider status without changing its code or timestamp.
     *
     * @param string $key
     * @param int $value
     * @param string|null $updatedAt
     */
    public function __construct(
        public string $key,
        public int $value,
        public ?string $updatedAt,
    ) {
    }

    /**
     * Validates the stable provider status fields in a decoded API response.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $status = ExchangePayload::object($payload, $metadata);

        return new self(
            key: ExchangePayload::string($status->key ?? null, 'key', $metadata),
            value: ExchangePayload::integer($status->value ?? null, 'value', $metadata),
            updatedAt: ExchangePayload::nullableString($status->updated_at ?? null, 'updated_at', $metadata),
        );
    }
}
