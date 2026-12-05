<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Summarizes the exchange activity of a referred client.
 */
final readonly class PartnerReferralOrders
{
    /**
     * @param int $total
     * @param int $completed
     * @param string|null $lastCompletedAt
     */
    public function __construct(
        public int $total,
        public int $completed,
        public ?string $lastCompletedAt,
    ) {
    }

    /**
     * Reads the referral order counters and optional completion time.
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
            $payload->integer('total'),
            $payload->integer('completed'),
            $payload->nullableString('last_completed_at'),
        );
    }
}
