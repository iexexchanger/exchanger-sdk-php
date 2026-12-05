<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Wraps a webhook event and its associated deliveries.
 */
final readonly class EventResult
{
    /**
     * Stores the values of this webhook result.
     *
     * @param Event $event
     */
    public function __construct(
        public Event $event,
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
            Event::fromPayload($data->object('event'), $metadata),
        );
    }
}
