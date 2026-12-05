<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Represents a card verification using its masked number and verification decision.
 */
final readonly class CardVerification
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param string|null $uuid
     * @param int|null $orderId
     * @param int|null $currencyId
     * @param string|null $name
     * @param string $cardMask
     * @param VerificationStatus $status
     * @param CardFile $file
     * @param list<CardFile> $additionalFiles
     * @param string|null $message
     * @param string|null $createdAt
     * @param string|null $updatedAt
     */
    public function __construct(
        public int $id,
        public ?string $uuid,
        public ?int $orderId,
        public ?int $currencyId,
        public ?string $name,
        public string $cardMask,
        public VerificationStatus $status,
        public CardFile $file,
        public array $additionalFiles,
        public ?string $message,
        public ?string $createdAt,
        public ?string $updatedAt,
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
            uuid: $payload->nullableString('uuid'),
            orderId: $payload->nullableInteger('order_id'),
            currencyId: $payload->nullableInteger('currency_id'),
            name: $payload->nullableString('name'),
            cardMask: $payload->string('card_mask'),
            status: VerificationStatus::fromPayload($payload->value('status'), $metadata),
            file: CardFile::fromPayload($payload->value('file'), $metadata),
            additionalFiles: $payload->map('additional_files', CardFile::fromPayload(...)),
            message: $payload->nullableString('message'),
            createdAt: $payload->nullableString('created_at'),
            updatedAt: $payload->nullableString('updated_at'),
        );
    }
}
