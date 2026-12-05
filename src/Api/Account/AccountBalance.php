<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Holds the client's available and reserved balance as exact decimal strings.
 */
final readonly class AccountBalance
{
    /**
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
     * Validates the published balance fields without rounding either amount.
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
            available: $payload->decimal('available'),
            hold: $payload->decimal('hold'),
            currency: $payload->string('currency'),
        );
    }
}
