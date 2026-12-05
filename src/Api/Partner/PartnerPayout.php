<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Represents a partner payout and its exact stored debit and payment amounts.
 */
final readonly class PartnerPayout
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param string $status
     * @param PayoutAmount $amount
     * @param PayoutCurrency|null $currency
     * @param string|null $wallet
     * @param string|null $reason
     * @param string|null $createdAt
     * @param string|null $updatedAt
     * @param string|null $verifiedAt
     * @param string|null $rejectedAt
     */
    public function __construct(
        public int $id,
        public string $status,
        public PayoutAmount $amount,
        public ?PayoutCurrency $currency,
        public ?string $wallet,
        public ?string $reason,
        public ?string $createdAt,
        public ?string $updatedAt,
        public ?string $verifiedAt,
        public ?string $rejectedAt,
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
            status: $payload->string('status'),
            amount: PayoutAmount::fromPayload($payload->value('amount'), $metadata),
            currency: $payload->value('currency') === null ? null : PayoutCurrency::fromPayload($payload->value('currency'), $metadata),
            wallet: $payload->nullableString('wallet'),
            reason: $payload->nullableString('reason'),
            createdAt: $payload->nullableString('created_at'),
            updatedAt: $payload->nullableString('updated_at'),
            verifiedAt: $payload->nullableString('verified_at'),
            rejectedAt: $payload->nullableString('rejected_at'),
        );
    }
}
