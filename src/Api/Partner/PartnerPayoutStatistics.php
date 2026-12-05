<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Counts payout requests and preserves settled and pending amounts by currency.
 */
final readonly class PartnerPayoutStatistics
{
    /**
     * @param int $total
     * @param int $paid
     * @param int $pending
     * @param int $rejected
     * @param string $paidAmount
     * @param string $pendingAmount
     * @param string|null $paidCurrency
     * @param string|null $pendingCurrency
     * @param list<PartnerPayoutCurrencySummary> $byCurrency
     */
    public function __construct(
        public int $total,
        public int $paid,
        public int $pending,
        public int $rejected,
        public string $paidAmount,
        public string $pendingAmount,
        public ?string $paidCurrency,
        public ?string $pendingCurrency,
        public array $byCurrency,
    ) {
    }

    /**
     * Decodes the payout aggregate without combining amounts in different currencies.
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
            total: $payload->integer('total'),
            paid: $payload->integer('paid'),
            pending: $payload->integer('pending'),
            rejected: $payload->integer('rejected'),
            paidAmount: $payload->decimal('paid_amount'),
            pendingAmount: $payload->decimal('pending_amount'),
            paidCurrency: $payload->nullableString('paid_currency'),
            pendingCurrency: $payload->nullableString('pending_currency'),
            byCurrency: $payload->map('by_currency', PartnerPayoutCurrencySummary::fromPayload(...)),
        );
    }
}
