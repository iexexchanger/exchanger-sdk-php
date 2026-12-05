<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Groups the stable referral, exchange, payout and ledger metrics of a partner.
 */
final readonly class PartnerStatisticsSummary
{
    /**
     * @param PartnerReferralStatistics $referrals
     * @param PartnerExchangeStatistics $exchanges
     * @param PartnerPayoutStatistics $payouts
     * @param PartnerLedgerStatistics $ledger
     */
    public function __construct(
        public PartnerReferralStatistics $referrals,
        public PartnerExchangeStatistics $exchanges,
        public PartnerPayoutStatistics $payouts,
        public PartnerLedgerStatistics $ledger,
    ) {
    }

    /**
     * Decodes the four published metric groups independently.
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
            referrals: PartnerReferralStatistics::fromPayload($payload->value('referrals'), $metadata),
            exchanges: PartnerExchangeStatistics::fromPayload($payload->value('exchanges'), $metadata),
            payouts: PartnerPayoutStatistics::fromPayload($payload->value('payouts'), $metadata),
            ledger: PartnerLedgerStatistics::fromPayload($payload->value('ledger'), $metadata),
        );
    }
}
