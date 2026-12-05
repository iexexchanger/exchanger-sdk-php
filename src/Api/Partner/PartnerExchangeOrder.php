<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes the source exchange order of a partner accrual or reversal.
 */
final readonly class PartnerExchangeOrder
{
    /**
     * @param int $id
     * @param string $publicId
     * @param int $statusId
     * @param string $amountIn
     * @param string $amountOut
     * @param string|null $rate
     */
    public function __construct(
        public int $id,
        public string $publicId,
        public int $statusId,
        public string $amountIn,
        public string $amountOut,
        public ?string $rate,
    ) {
    }

    /**
     * Preserves the order's published monetary precision and optional rate.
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
            id: $payload->integer('id'),
            publicId: $payload->string('public_id'),
            statusId: $payload->integer('status_id'),
            amountIn: $payload->decimal('amount_in'),
            amountOut: $payload->decimal('amount_out'),
            rate: $payload->nullableString('rate'),
        );
    }
}
