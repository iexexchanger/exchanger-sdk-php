<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use SensitiveParameter;
use stdClass;

/**
 * Records the public diagnostics of an outbound delivery.
 */
final readonly class Delivery
{
    /**
     * Stores the values of this webhook result.
     *
     * @param string $id
     * @param string $status
     * @param int $attempt
     * @param string|null $payloadVersion
     * @param string|null $signatureVersion
     * @param string|null $retryBlockedReason
     * @param stdClass|null $endpoint
     * @param stdClass|null $event
     * @param stdClass|null $request
     * @param stdClass|null $response
     * @param stdClass|null $error
     * @param list<Attempt> $attempts
     * @param string|null $nextRetryAt
     * @param string|null $deliveredAt
     * @param string|null $createdAt
     * @param string|null $updatedAt
     */
    public function __construct(
        public string $id,
        public string $status,
        public int $attempt,
        public ?string $payloadVersion,
        public ?string $signatureVersion,
        public ?string $retryBlockedReason,
        public ?stdClass $endpoint,
        public ?stdClass $event,
        public ?stdClass $request,
        public ?stdClass $response,
        public ?stdClass $error,
        public array $attempts,
        public ?string $nextRetryAt,
        public ?string $deliveredAt,
        public ?string $createdAt,
        public ?string $updatedAt,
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
            $data->string('id'),
            $data->string('status'),
            $data->integer('attempt'),
            $data->nullableString('payload_version'),
            $data->nullableString('signature_version'),
            $data->nullableString('retry_blocked_reason'),
            $data->nullableObject('endpoint'),
            $data->nullableObject('event'),
            $data->nullableObject('request'),
            $data->nullableObject('response'),
            $data->nullableObject('error'),
            $data->items('attempts', Attempt::fromPayload(...), optional: true),
            $data->nullableString('next_retry_at'),
            $data->nullableString('delivered_at'),
            $data->nullableString('created_at'),
            $data->nullableString('updated_at'),
        );
    }
}
