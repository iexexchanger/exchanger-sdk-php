<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Contains the partner's shareable URL and referral code.
 *
 * Use the URL returned by the installation to preserve its tracking format.
 *
 * @see PartnerAccount
 */
final readonly class PartnerReferralLink extends Record
{
    public ?int $id;

    public ?string $code;

    public ?string $url;

    public ?string $createdAt;

    /**
     * Checks each component of the referral link independently, including its creation
     * time.
     *
     * A null url remains distinct from a missing field and is never reconstructed from
     * the referral code.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::nullable($raw, 'id', Value::integer(...));
        $this->code = Value::nullable($raw, 'code', Value::text(...));
        $this->url = Value::nullable($raw, 'url', Value::text(...));
        $this->createdAt = Value::nullable($raw, 'created_at', Value::text(...));
    }
}
