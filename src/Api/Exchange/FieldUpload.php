<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Represents a one-time token for a file attached to an exchange form field.
 */
final readonly class FieldUpload
{
    /**
     * Stores the token, expiry and identifying metadata returned for the upload.
     *
     * @param string $token
     * @param string $publicId
     * @param string $name
     * @param string $extension
     * @param string $mimeType
     * @param int $sizeBytes
     * @param string $expiresAt
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public string $token,
        public string $publicId,
        public string $name,
        public string $extension,
        public string $mimeType,
        public int $sizeBytes,
        public string $expiresAt,
        public stdClass $wire,
    ) {
    }

    /**
     * Decodes the exchanger's result and validates the stable wire fields.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $payload = ExchangePayload::object($payload, $metadata);

        return new self(
            token: ExchangePayload::string($payload->token ?? null, 'token', $metadata),
            publicId: ExchangePayload::string($payload->public_id ?? null, 'public_id', $metadata),
            name: ExchangePayload::string($payload->name ?? null, 'name', $metadata),
            extension: ExchangePayload::string($payload->extension ?? null, 'extension', $metadata),
            mimeType: ExchangePayload::string($payload->mime_type ?? null, 'mime_type', $metadata),
            sizeBytes: ExchangePayload::integer($payload->size_bytes ?? null, 'size_bytes', $metadata),
            expiresAt: ExchangePayload::string($payload->expires_at ?? null, 'expires_at', $metadata),
            wire: $payload,
        );
    }
}
