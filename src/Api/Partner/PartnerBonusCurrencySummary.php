<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Summarizes confirmed bonus accruals in one currency.
 */
final readonly class PartnerBonusCurrencySummary
{
    /**
     * @param string|null $currency
     * @param string $bonusSum
     * @param int $confirmedAccruals
     */
    public function __construct(
        public ?string $currency,
        public string $bonusSum,
        public int $confirmedAccruals,
    ) {
    }

    /**
     * Preserves the exact amount and the server's optional currency code.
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
            $payload->decimal('bonus_sum'),
            $payload->integer('confirmed_accruals'),
        );
    }
}
