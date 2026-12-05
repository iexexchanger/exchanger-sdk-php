<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use SensitiveParameter;

/**
 * Contains one page of delivery records.
 */
final readonly class DeliveriesResult
{
    private const int MAX_PAGE_ITEMS = 100;

    /**
     * Stores the values of this webhook result.
     *
     * @param list<Delivery> $deliveries
     */
    public function __construct(
        public array $deliveries,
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
            $data->items('deliveries', Delivery::fromPayload(...), maxItems: self::MAX_PAGE_ITEMS),
        );
    }
}
