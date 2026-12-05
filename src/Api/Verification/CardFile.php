<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes a card image or additional photo and its server-approved preview.
 */
final readonly class CardFile
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string|null $image
     * @param string|null $preview
     * @param string|null $originalName
     * @param string|null $mime
     * @param int|null $size
     */
    public function __construct(
        public ?string $image,
        public ?string $preview,
        public ?string $originalName,
        public ?string $mime,
        public ?int $size,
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
            image: $payload->nullableString('image'),
            preview: $payload->nullableString('preview'),
            originalName: $payload->nullableString('original_name'),
            mime: $payload->nullableString('mime'),
            size: $payload->nullableInteger('size'),
        );
    }
}
