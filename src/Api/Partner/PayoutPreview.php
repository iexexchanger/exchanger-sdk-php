<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports a non-reserving payout calculation and its quoted fees and precision.
 */
final readonly class PayoutPreview
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param PayoutAmount $amount
     * @param PayoutCurrency $currency
     * @param PayoutFees $fees
     * @param int $precision
     * @param bool $confirmationRequired
     * @param string $calculatedAt
     */
    public function __construct(
        public PayoutAmount $amount,
        public PayoutCurrency $currency,
        public PayoutFees $fees,
        public int $precision,
        public bool $confirmationRequired,
        public string $calculatedAt,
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
            amount: PayoutAmount::fromPayload($payload->value('amount'), $metadata),
            currency: PayoutCurrency::fromPayload($payload->value('currency'), $metadata),
            fees: PayoutFees::fromPayload($payload->value('fees'), $metadata),
            precision: $payload->integer('precision'),
            confirmationRequired: $payload->boolean('confirmation_required'),
            calculatedAt: $payload->string('calculated_at'),
        );
    }
}
