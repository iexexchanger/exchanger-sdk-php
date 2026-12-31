<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Selects a sample event and optional destination for an api.test delivery.
 * The test payload remains an object even when explicitly empty.
 */
final readonly class TestNotification extends Body
{
    /**
     * Allows the installation to choose defaults for omitted test parameters.
     *
     * @param array<array-key, mixed>|null $payload
     * @param string|null $endpointId Endpoint UUID, omitted when the server should select matching destinations.
     * @param string|null $eventType Selects the sample represented inside the test event.
     *
     * @throws InputException For a malformed endpoint UUID, a blank event type or an oversized payload.
     */
    public function __construct(
        #[SensitiveParameter] ?string $endpointId = null,
        #[SensitiveParameter] ?string $eventType = null,
        #[SensitiveParameter] ?array $payload = null,
    ) {
        if ($eventType !== null && trim($eventType) === '') {
            throw new InputException('A supplied test event type cannot be blank.');
        }
        parent::__construct([
            'endpoint_id' => $endpointId === null ? null : Guard::webhookReference($endpointId),
            'event_type' => $eventType,
            'payload' => Guard::map($payload),
        ]);
    }
}
