<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Contains a page of receipt attachments and its next offset.
 */
final readonly class ReceiptPage
{
    /**
     * Stores the attachments and the last ID to pass to the next receipts request.
     *
     * @param list<Receipt> $receipts
     * @param int|null $nextAfterId
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public array $receipts,
        public ?int $nextAfterId,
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
            receipts: ExchangePayload::mapList($payload->receipts ?? null, $metadata, Receipt::fromPayload(...)),
            nextAfterId: ExchangePayload::nullableInteger($payload->next_after_id ?? null, 'next_after_id', $metadata),
            wire: $payload,
        );
    }
}
