<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Counts referred clients and their recent qualifying activity.
 */
final readonly class PartnerReferralStatistics
{
    /**
     * @param int $total
     * @param int $withBonusOrders
     * @param int $activeLast30Days
     */
    public function __construct(
        public int $total,
        public int $withBonusOrders,
        public int $activeLast30Days,
    ) {
    }

    /**
     * Reads the published referral counters.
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
            $payload->integer('with_bonus_orders'),
            $payload->integer('active_last_30_days'),
        );
    }
}
