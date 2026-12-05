<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Platform;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports billing counters and exact decimal charges for the API token.
 */
final readonly class UsageBilling
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $currency
     * @param string $unitPrice
     * @param int $billableUnits
     * @param string $estimatedAmount
     */
    public function __construct(
        public string $currency,
        public string $unitPrice,
        public int $billableUnits,
        public string $estimatedAmount,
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
            currency: $payload->string('currency'),
            unitPrice: $payload->decimal('unit_price'),
            billableUnits: $payload->integer('billable_units'),
            estimatedAmount: $payload->decimal('estimated_amount'),
        );
    }
}
