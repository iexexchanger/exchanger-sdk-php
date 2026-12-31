<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the account that joined through a referral.
 *
 * Its creation time can differ from the referral record's timestamp.
 *
 * @see PartnerReferral
 */
final readonly class PartnerReferralClient extends Record
{
    public int $id;

    public string $name;

    public string $email;

    public ?string $createdAt;

    /**
     * Decodes the referred account's integer ID and required contact strings together.
     *
     * The created_at key may contain null, keeping the account's registration date
     * independent of the referral date.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->email = Value::text($raw->email ?? null);
        $this->createdAt = Value::nullable($raw, 'created_at', Value::text(...));
    }
}
