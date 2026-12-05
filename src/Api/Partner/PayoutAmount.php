<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Distinguishes the exact payout amount from the amount debited in the partner base currency.
 */
final readonly class PayoutAmount
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $requested
     * @param string $base
     * @param string $baseCurrency
     */
    public function __construct(
        public string $requested,
        public string $base,
        public string $baseCurrency,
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
            requested: $payload->decimal('requested'),
            base: $payload->decimal('base'),
            baseCurrency: $payload->string('base_currency'),
        );
    }
}
