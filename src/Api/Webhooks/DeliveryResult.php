<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Wraps a single delivery record.
 */
final readonly class DeliveryResult
{
    /**
     * Stores the values of this webhook result.
     *
     * @param Delivery $delivery
     */
    public function __construct(
        public Delivery $delivery,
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
            Delivery::fromPayload($data->object('delivery'), $metadata),
        );
    }
}
