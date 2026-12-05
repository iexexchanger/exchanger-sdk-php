<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports authorization, count, size, and accepted MIME types for additional card photos.
 */
final readonly class CardPhotoRules
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param bool $enabled
     * @param int $maxCount
     * @param int $maxFileSizeMb
     * @param list<string> $acceptedMimeTypes
     */
    public function __construct(
        public bool $enabled,
        public int $maxCount,
        public int $maxFileSizeMb,
        public array $acceptedMimeTypes,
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
            enabled: $payload->boolean('enabled'),
            maxCount: $payload->integer('max_count'),
            maxFileSizeMb: $payload->integer('max_file_size_mb'),
            acceptedMimeTypes: $payload->strings('accepted_mime_types'),
        );
    }
}
