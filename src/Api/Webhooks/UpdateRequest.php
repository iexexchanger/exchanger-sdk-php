<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use stdClass;

/**
 * Describes a partial subscription update. Null properties are left unchanged.
 */
final readonly class UpdateRequest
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
        public ?string $name = null,
        public ?string $url = null,
        public ?array $events = null,
        public ?string $status = null,
        public ?string $payloadVersion = null,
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
}
