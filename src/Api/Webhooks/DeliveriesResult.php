<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Contains one page of delivery records.
 */
final readonly class DeliveriesResult
{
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
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $data = new Payload($payload, $metadata);

        return new self(
            $data->items('deliveries', Delivery::fromPayload(...)),
        );
    }
}
