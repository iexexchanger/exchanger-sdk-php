<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Identifies one route field that must be supplied before creating an order.
 */
final readonly class PreflightMissingField
{
    /**
     * Stores the server's field key, type and localized message.
     *
     * @param string $field
     * @param string $type
     * @param string $message
     */
    public function __construct(
        public string $field,
        public string $type,
        public string $message,
    ) {
    }

    /**
     * Validates a missing-field entry without interpreting its localized message.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $item = ExchangePayload::object($payload, $metadata);

        return new self(
            field: ExchangePayload::string($item->field ?? null, 'field', $metadata),
            type: ExchangePayload::string($item->type ?? null, 'type', $metadata),
            message: ExchangePayload::string($item->message ?? null, 'message', $metadata),
        );
    }
}
