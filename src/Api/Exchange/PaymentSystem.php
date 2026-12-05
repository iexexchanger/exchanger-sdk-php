<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Represents a payment system alongside its currencies, capabilities and form configuration.
 */
final readonly class PaymentSystem
{
    /**
     * Stores a payment system and makes extensible capabilities available to callers.
     *
     * @param int $id
     * @param string $name
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public int $id,
        public string $name,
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
            id: ExchangePayload::integer($payload->id ?? null, 'id', $metadata),
            name: ExchangePayload::string($payload->name ?? null, 'name', $metadata),
            wire: $payload,
        );
    }
}
