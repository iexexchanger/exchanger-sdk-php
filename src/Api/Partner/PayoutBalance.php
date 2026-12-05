<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports the balance, minimum, and precision used to determine payout eligibility.
 */
final readonly class PayoutBalance
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $available
     * @param string $currency
     * @param string $minimumPayout
     * @param bool $canRequest
     * @param int $precision
     */
    public function __construct(
        public string $available,
        public string $currency,
        public string $minimumPayout,
        public bool $canRequest,
        public int $precision,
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
            available: $payload->decimal('available'),
            currency: $payload->string('currency'),
            minimumPayout: $payload->decimal('minimum_payout'),
            canRequest: $payload->boolean('can_request'),
            precision: $payload->integer('precision'),
        );
    }
}
