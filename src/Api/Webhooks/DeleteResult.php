<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Identifies a revoked subscription.
 */
final readonly class DeleteResult
{
    /**
     * Stores the values of this webhook result.
     *
     * @param string $id
     * @param bool $deleted
     */
    public function __construct(
        public string $id,
        public bool $deleted,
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
            $data->string('id'),
            $data->boolean('deleted'),
        );
    }
}
