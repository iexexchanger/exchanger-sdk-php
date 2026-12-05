<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * Selects an optional endpoint, sample event type, and arbitrary test data.
 */
final readonly class TestRequest implements JsonSerializable
{
    /**
     * Configures a test event. The actual event type delivered is always api.test.
     *
     * @param string|null $endpointId
     * @param string|null $eventType
     * @param stdClass|null $payload
     */
    public function __construct(
        #[SensitiveParameter] public ?string $endpointId = null,
        #[SensitiveParameter] public ?string $eventType = null,
        #[SensitiveParameter] public ?stdClass $payload = null,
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

    /**
     * Reports selected test inputs without displaying arbitrary payload data.
     *
     * @return array{hasEndpointId: bool, hasEventType: bool, hasPayload: bool}
     */
    public function __debugInfo(): array
    {
        return [
            'hasEndpointId' => $this->endpointId !== null,
            'hasEventType' => $this->eventType !== null,
            'hasPayload' => $this->payload !== null,
        ];
    }

    /**
     * Uses the redacted diagnostic shape for generic JSON serialization.
     *
     * @return array{hasEndpointId: bool, hasEventType: bool, hasPayload: bool}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
