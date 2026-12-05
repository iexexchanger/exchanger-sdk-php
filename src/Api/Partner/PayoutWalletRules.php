<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports the wallet mask and length limits for a payout currency.
 */
final readonly class PayoutWalletRules
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $mask
     * @param int $minLength
     * @param int $maxLength
     */
    public function __construct(
        public string $mask,
        public int $minLength,
        public int $maxLength,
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
            mask: $payload->string('mask'),
            minLength: $payload->integer('min_length'),
            maxLength: $payload->integer('max_length'),
        );
    }
}
