<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports bonus order counts and exact accrual totals by currency.
 */
final readonly class PartnerExchangeStatistics
{
    /**
     * @param int $bonusOrders
     * @param int $bonusOrdersInCurrency
     * @param string|null $currency
     * @param string $totalBonus
     * @param string $averageBonus
     * @param list<PartnerBonusCurrencySummary> $byCurrency
     * @param string|null $firstBonusAt
     * @param string|null $lastBonusAt
     */
    public function __construct(
        public int $bonusOrders,
        public int $bonusOrdersInCurrency,
        public ?string $currency,
        public string $totalBonus,
        public string $averageBonus,
        public array $byCurrency,
        public ?string $firstBonusAt,
        public ?string $lastBonusAt,
    ) {
    }

    /**
     * Decodes aggregate bonus values without losing fractional precision.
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
            bonusOrders: $payload->integer('bonus_orders'),
            bonusOrdersInCurrency: $payload->integer('bonus_orders_in_currency'),
            currency: $payload->nullableString('currency'),
            totalBonus: $payload->decimal('total_bonus'),
            averageBonus: $payload->decimal('avg_bonus'),
            byCurrency: $payload->map('by_currency', PartnerBonusCurrencySummary::fromPayload(...)),
            firstBonusAt: $payload->nullableString('first_bonus_at'),
            lastBonusAt: $payload->nullableString('last_bonus_at'),
        );
    }
}
