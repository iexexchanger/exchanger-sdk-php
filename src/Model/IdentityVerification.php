<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Tracks the status and review of an identity submission.
 *
 * Use the opaque public reference in uuid for follow-up calls. Submitted form
 * values and documents remain with the reviewer.
 *
 * @see VerificationSubmissions
 * @see \IEXExchanger\Sdk\Resources\Verification::identity()
 * @see \IEXExchanger\Sdk\Resources\Verification::submitIdentity()
 */
final readonly class IdentityVerification extends Record
{
    public int $id;

    public string $uuid;

    public string $source;

    public string $purpose;

    public VerificationStatus $status;

    public IdentityReview $review;

    public ?string $createdAt;

    public ?string $updatedAt;

    /**
     * Checks the manual review source and public reference before exposing a
     * submission through either the identity or order workflow.
     *
     * The created_at and updated_at keys remain mandatory when their values are null.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->uuid = Value::text($raw->uuid ?? null);
        $this->source = Value::text($raw->source ?? null);
        if ($this->source !== 'manual_kyc' || !Value::isIdentityReference($this->uuid)) {
            throw new ProtocolException('Expected a manual identity submission with a public reference.');
        }
        $this->purpose = Value::text($raw->purpose ?? null);
        $this->status = VerificationStatus::decode($raw->status ?? null);
        Value::sameId($this->id, $this->status->verificationId);
        if ($this->status->verificationUuid !== null && $this->status->verificationUuid !== $this->uuid) {
            throw new ProtocolException('The review status belongs to another identity submission.');
        }
        $this->review = IdentityReview::decode($raw->review ?? null);
        $this->createdAt = Value::nullable($raw, 'created_at', Value::text(...));
        $this->updatedAt = Value::nullable($raw, 'updated_at', Value::text(...));
    }
}
