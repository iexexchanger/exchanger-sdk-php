<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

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
     * @param string|null $endpointId Limits test delivery to a single destination.
     * @param string|null $eventType Selects the sample represented inside the test event.
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException If the custom payload exceeds the object field budget.
     */
    public function __construct(
        #[SensitiveParameter] ?string $endpointId = null,
        #[SensitiveParameter] ?string $eventType = null,
        #[SensitiveParameter] ?array $payload = null,
    ) {
        parent::__construct([
            'endpoint_id' => $endpointId,
            'event_type' => $eventType,
            'payload' => Guard::map($payload),
        ]);
    }
}
