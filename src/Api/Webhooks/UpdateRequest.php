<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * Describes a partial subscription update. Null properties are left unchanged.
 */
final readonly class UpdateRequest implements JsonSerializable
{
    /**
     * Identifies the editable subscription fields to include in the PATCH request.
     *
     * @param string|null $name
     * @param string|null $url
     * @param list<string>|null $events
     * @param string|null $status
     * @param string|null $payloadVersion Use v2 when specifying a version.
     */
    public function __construct(
        #[SensitiveParameter] public ?string $name = null,
        #[SensitiveParameter] public ?string $url = null,
        #[SensitiveParameter] public ?array $events = null,
        #[SensitiveParameter] public ?string $status = null,
        #[SensitiveParameter] public ?string $payloadVersion = null,
    ) {
    }

    /**
     * Preserves the JSON object shape even when the update changes no fields.
     *
     * @internal
     *
     * @return stdClass
     */
    public function toPayload(): stdClass
    {
        return (object) array_filter([
            'name' => $this->name,
            'url' => $this->url,
            'events' => $this->events,
            'status' => $this->status,
            'payload_version' => $this->payloadVersion,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Describes which update fields are present without printing their values.
     *
     * @return array{hasName: bool, hasUrl: bool, eventsCount: int|null, hasStatus: bool, hasPayloadVersion: bool}
     */
    public function __debugInfo(): array
    {
        return [
            'hasName' => $this->name !== null,
            'hasUrl' => $this->url !== null,
            'eventsCount' => $this->events === null ? null : count($this->events),
            'hasStatus' => $this->status !== null,
            'hasPayloadVersion' => $this->payloadVersion !== null,
        ];
    }

    /**
     * Uses the redacted diagnostic shape for generic JSON serialization.
     *
     * @return array{hasName: bool, hasUrl: bool, eventsCount: int|null, hasStatus: bool, hasPayloadVersion: bool}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
