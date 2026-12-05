<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports the partner identity, referral link, current program, and its balances and statistics.
 */
final readonly class PartnerProfile
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param PartnerIdentity $partner
     * @param PartnerReferralLink $referralLink
     * @param PartnerProgram|null $program
     * @param PartnerBalance $balance
     * @param PartnerStatisticsSummary $statistics
     */
    public function __construct(
        public PartnerIdentity $partner,
        public PartnerReferralLink $referralLink,
        public ?PartnerProgram $program,
        public PartnerBalance $balance,
        public PartnerStatisticsSummary $statistics,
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
            partner: PartnerIdentity::fromPayload($payload->value('partner'), $metadata),
            referralLink: PartnerReferralLink::fromPayload($payload->value('referral_link'), $metadata),
            program: $payload->value('program') === null ? null : PartnerProgram::fromPayload($payload->value('program'), $metadata),
            balance: PartnerBalance::fromPayload($payload->value('balance'), $metadata),
            statistics: PartnerStatisticsSummary::fromPayload($payload->value('statistics'), $metadata),
        );
    }
}
