<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Holds the public and tracking identifiers available in compact order responses.
 */
final readonly class OrderIdentity
{
    /**
     * Stores identifiers exactly as provided by the exchanger.
     *
     * @param string $publicId
     * @param string|null $trackingId
     */
    public function __construct(
        public string $publicId,
        public ?string $trackingId,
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
            publicId: ExchangePayload::string($payload->public_id ?? null, 'public_id', $metadata),
            trackingId: ExchangePayload::nullableString($payload->tracking_id ?? null, 'tracking_id', $metadata),
        );
    }
}
