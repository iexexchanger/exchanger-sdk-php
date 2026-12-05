<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Contains subscriptions, the event catalog, and the subscription limits.
 */
final readonly class ListResult
{
    /**
     * Stores the values of this webhook result.
     *
     * @param list<Endpoint> $endpoints
     * @param list<CatalogItem> $events
     * @param stdClass $limits
     */
    public function __construct(
        public array $endpoints,
        public array $events,
        public stdClass $limits,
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
            $data->items('endpoints', Endpoint::fromPayload(...)),
            $data->items('events', CatalogItem::fromPayload(...)),
            $data->object('limits'),
        );
    }
}
