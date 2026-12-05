<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Represents a client review and the optional related order visible to its owner.
 */
final readonly class Review
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param ReviewStatus $status
     * @param string|null $name
     * @param string|null $text
     * @param int $rating
     * @param ReviewOrder|null $order
     * @param ReviewTimestamps $timestamps
     */
    public function __construct(
        public int $id,
        public ReviewStatus $status,
        public ?string $name,
        public ?string $text,
        public int $rating,
        public ?ReviewOrder $order,
        public ReviewTimestamps $timestamps,
    ) {
    }

    /**
     * Decodes the result without interpreting server-owned identifiers or presentation values.
     *
     * @internal
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            id: $payload->integer('id'),
            status: ReviewStatus::fromPayload($payload->value('status'), $metadata),
            name: $payload->nullableString('name'),
            text: $payload->nullableString('text'),
            rating: $payload->integer('rating'),
            order: $payload->value('order') === null
                ? null
                : ReviewOrder::fromPayload($payload->value('order'), $metadata),
            timestamps: ReviewTimestamps::fromPayload($payload->value('timestamps'), $metadata),
        );
    }
}
