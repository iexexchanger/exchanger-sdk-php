<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports partner balances as exact decimal strings in the stated currency.
 */
final readonly class PartnerBalance
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $available
     * @param string $hold
     * @param string $currency
     */
    public function __construct(
        public string $available,
        public string $hold,
        public string $currency,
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
            hold: $payload->decimal('hold'),
            currency: $payload->string('currency'),
        );
    }
}
