<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Associates an event name with its localized title.
 */
final readonly class CatalogItem
{
    /**
     * Stores the values of this webhook result.
     *
     * @param string $event
     * @param string $title
     */
    public function __construct(
        public string $event,
        public string $title,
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
            $data->string('event'),
            $data->string('title'),
        );
    }
}
