<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports exact referral and overall earned and withdrawn ledger totals.
 */
final readonly class PartnerLedgerStatistics
{
    /**
     * @param string $referralTotalEarned
     * @param string $referralTotalWithdrawn
     * @param string $totalEarned
     * @param string $totalWithdrawn
     */
    public function __construct(
        public string $referralTotalEarned,
        public string $referralTotalWithdrawn,
        public string $totalEarned,
        public string $totalWithdrawn,
    ) {
    }

    /**
     * Reads the ledger totals as decimal strings without rounding.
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
            $payload->decimal('referral_total_earned'),
            $payload->decimal('referral_total_withdrawn'),
            $payload->decimal('total_earned'),
            $payload->decimal('total_withdrawn'),
        );
    }
}
