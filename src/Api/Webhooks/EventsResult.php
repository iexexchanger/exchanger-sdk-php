<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use SensitiveParameter;

/**
 * Contains one page of webhook event records.
 */
final readonly class EventsResult
{
    private const int MAX_PAGE_ITEMS = 100;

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
    public static function fromPayload(#[SensitiveParameter] mixed $payload, #[SensitiveParameter] ResponseMetadata $metadata): self
    {
        $data = new Payload($payload, $metadata);

        return new self(
            $data->items('events', Event::fromPayload(...), maxItems: self::MAX_PAGE_ITEMS),
        );
    }
}
