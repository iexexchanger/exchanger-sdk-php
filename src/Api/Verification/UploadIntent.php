<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports the current lifecycle state and constraints for one document upload intent.
 */
final readonly class UploadIntent
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param string $uuid
     * @param string $purpose
     * @param string|null $resourceType
     * @param string|null $resourceId
     * @param string|null $fieldKey
     * @param string $status
     * @param list<string> $allowedExtensions
     * @param int $maxBytes
     * @param UploadedFile $file
     * @param string|null $expiresAt
     * @param string|null $committedAt
     * @param string|null $consumedAt
     */
    public function __construct(
        public int $id,
        public string $uuid,
        public string $purpose,
        public ?string $resourceType,
        public ?string $resourceId,
        public ?string $fieldKey,
        public string $status,
        public array $allowedExtensions,
        public int $maxBytes,
        public UploadedFile $file,
        public ?string $expiresAt,
        public ?string $committedAt,
        public ?string $consumedAt,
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
            uuid: $payload->string('uuid'),
            purpose: $payload->string('purpose'),
            resourceType: $payload->nullableString('resource_type'),
            resourceId: $payload->nullableString('resource_id'),
            fieldKey: $payload->nullableString('field_key'),
            status: $payload->string('status'),
            allowedExtensions: $payload->strings('allowed_extensions'),
            maxBytes: $payload->integer('max_bytes'),
            file: UploadedFile::fromPayload($payload->value('file'), $metadata),
            expiresAt: $payload->nullableString('expires_at'),
            committedAt: $payload->nullableString('committed_at'),
            consumedAt: $payload->nullableString('consumed_at'),
        );
    }
}
