<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Contains one page of webhook event records.
 */
final readonly class EventsResult
{
    /**
     * Stores the values of this webhook result.
     *
     * @param list<Event> $events
     */
    public function __construct(
        public array $events,
    ) {
    }

    /**
     * Hydrates the model from the corresponding response object.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $data = new Payload($payload, $metadata);

        return new self(
            $data->items('events', Event::fromPayload(...)),
        );
    }
}
