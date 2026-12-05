<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use JsonSerializable;
use SensitiveParameter;

/**
 * Defines the destination and event names for a new webhook subscription.
 */
final readonly class CreateRequest implements JsonSerializable
{
    /**
     * Configures the subscription values accepted by the exchanger.
     *
     * @param string $name
     * @param string $url The server validates the final delivery destination.
     * @param list<string> $events
     * @param string|null $payloadVersion Use v2 when specifying a version.
     */
    public function __construct(
        #[SensitiveParameter] public string $name,
        #[SensitiveParameter] public string $url,
        #[SensitiveParameter] public array $events,
        #[SensitiveParameter] public ?string $payloadVersion = null,
    ) {
    }

    /**
     * Serializes the create payload and omits the version when it was not supplied.
     *
     * @internal
     *
     * @return array{name:string, url:string, events:list<string>, payload_version?:string}
     */
    public function toPayload(): array
    {
        $payload = ['name' => $this->name, 'url' => $this->url, 'events' => $this->events];
        if ($this->payloadVersion !== null) {
            $payload['payload_version'] = $this->payloadVersion;
        }

        return $payload;
    }

    /**
     * Shows the subscription shape without exposing its callback URL.
     *
     * @return array{eventsCount: int, hasPayloadVersion: bool}
     */
    public function __debugInfo(): array
    {
        return [
            'eventsCount' => count($this->events),
            'hasPayloadVersion' => $this->payloadVersion !== null,
        ];
    }

    /**
     * Uses the redacted diagnostic shape for generic JSON serialization.
     *
     * @return array{eventsCount: int, hasPayloadVersion: bool}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
