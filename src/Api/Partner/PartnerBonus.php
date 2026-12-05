<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Represents an exact accrual amount and percentage in the stated currency.
 */
final readonly class PartnerBonus
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $amount
     * @param string|null $currency
     * @param string $percent
     */
    public function __construct(
        public string $amount,
        public ?string $currency,
        public string $percent,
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
            amount: $payload->decimal('amount'),
            currency: $payload->nullableString('currency'),
            percent: $payload->decimal('percent'),
        );
    }
}
