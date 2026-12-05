<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes the exact percentage and fixed fee applied by a payout method.
 */
final readonly class PayoutFees
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $percent
     * @param string $fixed
     */
    public function __construct(
        public string $percent,
        public string $fixed,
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
            percent: $payload->decimal('percent'),
            fixed: $payload->decimal('fixed'),
        );
    }
}
