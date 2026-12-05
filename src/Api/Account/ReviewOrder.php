<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Exposes related order identifiers and amounts only when the API discloses them to the owner.
 */
final readonly class ReviewOrder
{
    /**
     * @param int $id
     * @param string|null $publicId
     * @param string|null $trackingId
     * @param ReviewOrderAmounts $amounts
     */
    public function __construct(
        public int $id,
        public ?string $publicId,
        public ?string $trackingId,
        public ReviewOrderAmounts $amounts,
    ) {
    }

    /**
     * Validates the owner-visible order summary in a review response.
     *
     * @internal
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            id: $payload->integer('id'),
            publicId: $payload->nullableString('public_id'),
            trackingId: $payload->nullableString('tracking_id'),
            amounts: ReviewOrderAmounts::fromPayload($payload->value('amounts'), $metadata),
        );
    }
}
