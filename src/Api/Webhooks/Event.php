<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Describes an event stored in the Delivery Center.
 */
final readonly class Event
{
    /**
     * Stores the values of this webhook result.
     *
     * @param string $id
     * @param string $type
     * @param stdClass|null $resource
     * @param string $status
     * @param string|null $requestId
     * @param string|null $correlationId
     * @param string|null $idempotencyKey
     * @param stdClass $payload
     * @param int $deliveriesCount
     * @param list<Delivery> $deliveries
     * @param string|null $availableAt
     * @param string|null $dispatchedAt
     * @param string|null $completedAt
     * @param string|null $createdAt
     * @param string|null $updatedAt
     */
    public function __construct(
        public string $id,
        public string $type,
        public ?stdClass $resource,
        public string $status,
        public ?string $requestId,
        public ?string $correlationId,
        public ?string $idempotencyKey,
        public stdClass $payload,
        public int $deliveriesCount,
        public array $deliveries,
        public ?string $availableAt,
        public ?string $dispatchedAt,
        public ?string $completedAt,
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
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $data = new Payload($payload, $metadata);

        return new self(
            $data->string('id'),
            $data->string('type'),
            $data->nullableObject('resource'),
            $data->string('status'),
            $data->nullableString('request_id'),
            $data->nullableString('correlation_id'),
            $data->nullableString('idempotency_key'),
            $data->object('payload'),
            $data->integer('deliveries_count'),
            $data->items('deliveries', Delivery::fromPayload(...), optional: true),
            $data->nullableString('available_at'),
            $data->nullableString('dispatched_at'),
            $data->nullableString('completed_at'),
            $data->nullableString('created_at'),
            $data->nullableString('updated_at'),
        );
    }
}
