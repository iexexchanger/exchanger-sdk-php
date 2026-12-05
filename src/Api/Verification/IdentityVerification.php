<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Represents a manual or legacy identity verification visible to its owner.
 */
final readonly class IdentityVerification
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param string|null $uuid
     * @param string|null $source
     * @param string $purpose
     * @param string|null $fullName
     * @param list<string>|null $files Null when the endpoint does not expose legacy attachments.
     * @param VerificationStatus $status
     * @param IdentityReview $review
     * @param string|null $createdAt
     * @param string|null $updatedAt
     */
    public function __construct(
        public int $id,
        public ?string $uuid,
        public ?string $source,
        public string $purpose,
        public ?string $fullName,
        public ?array $files,
        public VerificationStatus $status,
        public IdentityReview $review,
        public ?string $createdAt,
        public ?string $updatedAt,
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
            uuid: $payload->nullableString('uuid'),
            source: $payload->nullableString('source'),
            purpose: $payload->string('purpose'),
            fullName: $payload->nullableString('full_name'),
            files: $payload->value('files') === null ? null : $payload->strings('files'),
            status: VerificationStatus::fromPayload($payload->value('status'), $metadata),
            review: IdentityReview::fromPayload($payload->value('review'), $metadata),
            createdAt: $payload->nullableString('created_at'),
            updatedAt: $payload->nullableString('updated_at'),
        );
    }
}
