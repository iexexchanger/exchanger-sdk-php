<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Describes a payment receipt attachment without returning the file bytes.
 */
final readonly class Receipt
{
    /**
     * Stores the receipt identity and file metadata reported by the exchanger.
     *
     * @param int $id
     * @param string|null $mimeType
     * @param int|null $sizeBytes
     * @param string|null $createdAt
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public int $id,
        public ?string $mimeType,
        public ?int $sizeBytes,
        public ?string $createdAt,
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
            id: ExchangePayload::integer($payload->id ?? null, 'id', $metadata),
            mimeType: ExchangePayload::nullableString($payload->mime_type ?? null, 'mime_type', $metadata),
            sizeBytes: ExchangePayload::nullableInteger($payload->size_bytes ?? null, 'size_bytes', $metadata),
            createdAt: ExchangePayload::nullableString($payload->created_at ?? null, 'created_at', $metadata),
            wire: $payload,
        );
    }
}
