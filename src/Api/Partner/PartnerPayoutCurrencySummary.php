<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Separates settled and pending payouts for a single destination currency.
 */
final readonly class PartnerPayoutCurrencySummary
{
    /**
     * @param string|null $currency
     * @param string $paidAmount
     * @param string $pendingAmount
     */
    public function __construct(
        public ?string $currency,
        public string $paidAmount,
        public string $pendingAmount,
    ) {
    }

    /**
     * Reads the exact per-currency payout amounts.
     *
     * @internal
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            $payload->nullableString('currency'),
            $payload->decimal('paid_amount'),
            $payload->decimal('pending_amount'),
        );
    }
}
