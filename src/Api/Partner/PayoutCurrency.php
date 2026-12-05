<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Identifies a payout currency and its payment-system display information.
 */
final readonly class PayoutCurrency
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param string|null $code
     * @param string|null $payment
     * @param string|null $designation
     */
    public function __construct(
        public int $id,
        public ?string $code,
        public ?string $payment,
        public ?string $designation,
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
            id: $payload->integer('id'),
            code: $payload->nullableString('code'),
            payment: $payload->nullableString('payment'),
            designation: $payload->nullableString('designation'),
        );
    }
}
