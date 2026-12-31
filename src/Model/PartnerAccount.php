<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Collects the referral program, link, balance and statistics for the authenticated
 * partner.
 *
 * Keep financial data private to the account.
 *
 * @see \IEXExchanger\Sdk\Resources\Partners::profile()
 */
final readonly class PartnerAccount extends Record
{
    public PartnerProfile $partner;

    public PartnerReferralLink $referralLink;

    public ?PartnerProgram $program;

    public PartnerBalance $balance;

    public PartnerStatistics $statistics;

    /**
     * Decodes the partner profile, referral link, balance and statistics from the same
     * account response.
     *
     * The program field must be present even when its null value indicates that no tier
     * details were supplied.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->partner = PartnerProfile::decode($raw->partner ?? null);
        $this->referralLink = PartnerReferralLink::decode($raw->referral_link ?? null);
        $this->program = Value::nullable($raw, 'program', PartnerProgram::decode(...));
        $this->balance = PartnerBalance::decode($raw->balance ?? null);
        $this->statistics = PartnerStatistics::decode($raw->statistics ?? null);
    }
}
