<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports the file metadata recorded after an upload intent is committed.
 *
 * Every field can be null while no file has been attached to the intent.
 */
final readonly class UploadedFile
{
    /**
     * @param string|null $path
     * @param string|null $originalName
     * @param string|null $mime
     * @param int|null $size
     * @param string|null $checksum
     */
    public function __construct(
        public ?string $path,
        public ?string $originalName,
        public ?string $mime,
        public ?int $size,
        public ?string $checksum,
    ) {
    }

    /**
     * Reads committed file metadata without deriving state from nullable fields.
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
            path: $payload->nullableString('path'),
            originalName: $payload->nullableString('original_name'),
            mime: $payload->nullableString('mime'),
            size: $payload->nullableInteger('size'),
            checksum: $payload->nullableString('checksum'),
        );
    }
}
