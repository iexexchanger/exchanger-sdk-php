<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes the published form used to construct an identity verification request.
 */
final readonly class IdentityForm
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int|null $id
     * @param string $name
     * @param string|null $description
     * @param string $purpose
     * @param int $version
     * @param list<IdentityFormField> $fields
     * @param IdentityFormUpload $upload
     */
    public function __construct(
        public ?int $id,
        public string $name,
        public ?string $description,
        public string $purpose,
        public int $version,
        public array $fields,
        public IdentityFormUpload $upload,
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
            id: $payload->nullableInteger('id'),
            name: $payload->string('name'),
            description: $payload->nullableString('description'),
            purpose: $payload->string('purpose'),
            version: $payload->integer('version'),
            fields: $payload->map('fields', IdentityFormField::fromPayload(...)),
            upload: IdentityFormUpload::fromPayload($payload->value('upload'), $metadata),
        );
    }
}
