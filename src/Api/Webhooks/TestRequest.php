<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use stdClass;

/**
 * Selects an optional endpoint, sample event type, and arbitrary test data.
 */
final readonly class TestRequest
{
    /**
     * Configures a test event. The actual event type delivered is always api.test.
     *
     * @param string|null $endpointId
     * @param string|null $eventType
     * @param stdClass|null $payload
     */
    public function __construct(
        public ?string $endpointId = null,
        public ?string $eventType = null,
        public ?stdClass $payload = null,
    ) {
    }

    /**
     * Produces the optional JSON object accepted by the test endpoint.
     *
     * @internal
     *
     * @return stdClass
     */
    public function toPayload(): stdClass
    {
        return (object) array_filter([
            'endpoint_id' => $this->endpointId,
            'event_type' => $this->eventType,
            'payload' => $this->payload,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
