<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Reports a scheduled test delivery before the HTTP exchange.
 */
final readonly class TestDelivery
{
    /**
     * Stores the values of this webhook result.
     *
     * @param string $id
     * @param string $status
     * @param string|null $endpointId
     * @param string $payloadVersion
     * @param string $signatureVersion
     * @param string|null $retryBlockedReason
     */
    public function __construct(
        public string $id,
        public string $status,
        public ?string $endpointId,
        public string $payloadVersion,
        public string $signatureVersion,
        public ?string $retryBlockedReason,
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
            $data->string('status'),
            $data->nullableString('endpoint_id'),
            $data->string('payload_version'),
            $data->string('signature_version'),
            $data->nullableString('retry_blocked_reason'),
        );
    }
}
