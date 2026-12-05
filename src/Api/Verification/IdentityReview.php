<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes the reasons and timestamp of an identity verification review.
 */
final readonly class IdentityReview
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string|null $reason
     * @param string|null $comment
     * @param string|null $reviewedAt
     */
    public function __construct(
        public ?string $reason,
        public ?string $comment,
        public ?string $reviewedAt,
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
            reason: $payload->nullableString('reason'),
            comment: $payload->nullableString('comment'),
            reviewedAt: $payload->nullableString('reviewed_at'),
        );
    }
}
