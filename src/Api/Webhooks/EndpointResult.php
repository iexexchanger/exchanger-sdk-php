<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use SensitiveParameter;

/**
 * Wraps a single subscription returned by the webhook API.
 */
final readonly class EndpointResult
{
    /**
     * Stores the values of this webhook result.
     *
     * @param Endpoint $endpoint
     */
    public function __construct(
        public Endpoint $endpoint,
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
            Endpoint::fromPayload($data->object('endpoint'), $metadata),
        );
    }
}
