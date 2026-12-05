<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Describes a sandbox order simulation and the corresponding webhook event.
 */
final readonly class Simulation
{
    /**
     * Stores the simulation identity, event and preflight result.
     *
     * @param string $id
     * @param bool $willCreateOrder
     * @param string $eventId
     * @param Preflight $preflight
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public string $id,
        public bool $willCreateOrder,
        public string $eventId,
        public Preflight $preflight,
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
            id: ExchangePayload::string($payload->id ?? null, 'id', $metadata),
            willCreateOrder: ExchangePayload::boolean($payload->will_create_order ?? null, 'will_create_order', $metadata),
            eventId: ExchangePayload::string($payload->event_id ?? null, 'event_id', $metadata),
            preflight: Preflight::fromPayload($payload->preflight ?? null, $metadata),
            wire: $payload,
        );
    }
}
