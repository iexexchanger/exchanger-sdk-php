<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

/**
 * Defines the destination and event names for a new webhook subscription.
 */
final readonly class CreateRequest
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
        public string $name,
        public string $url,
        public array $events,
        public ?string $payloadVersion = null,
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
}
