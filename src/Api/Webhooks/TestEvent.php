<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Identifies a test event and its tracing metadata.
 */
final readonly class TestEvent
{
    /**
     * Stores the values of this webhook result.
     *
     * @param string $id
     * @param string $type
     * @param string $status
     * @param string $requestId
     * @param string $correlationId
     */
    public function __construct(
        public string $id,
        public string $type,
        public string $status,
        public string $requestId,
        public string $correlationId,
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
            $data->string('type'),
            $data->string('status'),
            $data->string('request_id'),
            $data->string('correlation_id'),
        );
    }
}
