<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the verification and its decision state.
 *
 * Use the final approval flag before considering the requirement satisfied.
 *
 * @see CardRequirements
 * @see CardVerification
 * @see IdentityRequirements
 * @see IdentityVerification
 */
final readonly class VerificationStatus extends Record
{
    public ?int $id;

    public string $key;

    public string $label;

    public bool $isFinalApproved;

    public ?int $verificationId;

    public ?string $verificationUuid;

    /**
     * Reads the decision key and label separately from the optional verification number
     * and UUID.
     *
     * A required is_final_approved boolean records the actual decision without relying
     * on the status label or a numeric ID.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = isset($raw->id) ? Value::integer($raw->id) : null;
        $this->key = Value::text($raw->key ?? null);
        $this->label = Value::text($raw->label ?? null);
        $this->isFinalApproved = Value::flag($raw->is_final_approved ?? null);
        $this->verificationId = isset($raw->verification_id) ? Value::integer($raw->verification_id) : null;
        $this->verificationUuid = isset($raw->verification_uuid) ? Value::text($raw->verification_uuid) : null;
    }
}
