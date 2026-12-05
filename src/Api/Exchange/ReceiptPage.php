<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use SensitiveParameter;
use stdClass;

/**
 * Contains a page of receipt attachments and its next offset.
 */
final readonly class ReceiptPage
{
    private const int MAX_PAGE_ITEMS = 100;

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
    public static function fromPayload(#[SensitiveParameter] mixed $payload, #[SensitiveParameter] ResponseMetadata $metadata): self
    {
        $payload = ExchangePayload::object($payload, $metadata);
        $receipts = ExchangePayload::list($payload->receipts ?? null, $metadata);
        if (count($receipts) > self::MAX_PAGE_ITEMS) {
            throw new ProtocolException('The exchange receipt page exceeds the maximum of 100 items.', $metadata);
        }

        return new self(
            receipts: ExchangePayload::mapList($receipts, $metadata, Receipt::fromPayload(...)),
            nextAfterId: ExchangePayload::nullableInteger($payload->next_after_id ?? null, 'next_after_id', $metadata),
            wire: $payload,
        );
    }
}
