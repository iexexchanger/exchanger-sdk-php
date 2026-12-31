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
 * Use its returned UUID for follow-up calls and keep personal information private.
 *
 * @see VerificationSubmissions
 * @see \IEXExchanger\Sdk\Resources\Verification::identity()
 * @see \IEXExchanger\Sdk\Resources\Verification::submitIdentity()
 */
final readonly class IdentityVerification extends Record
{
    public int $id;

    public ?string $uuid;

    public ?string $source;

    public string $purpose;

    public ?string $fullName;

    /**
     * @var list<string>|null
     */
    public ?array $files;

    public VerificationStatus $status;

    public IdentityReview $review;

    public ?string $createdAt;

    public ?string $updatedAt;

    /**
     * Requires a numeric submission ID and purpose, then maps status and review to
     * distinct records.
     *
     * The uuid, created_at and updated_at keys remain mandatory even when their values
     * are explicitly null.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->uuid = Value::nullable($raw, 'uuid', Value::text(...));
        $this->source = isset($raw->source) ? Value::text($raw->source) : null;
        $this->purpose = Value::text($raw->purpose ?? null);
        $this->fullName = isset($raw->full_name) ? Value::text($raw->full_name) : null;
        $this->files = isset($raw->files) ? Value::items($raw->files, Value::text(...)) : null;
        $this->status = VerificationStatus::decode($raw->status ?? null);
        $this->review = IdentityReview::decode($raw->review ?? null);
        $this->createdAt = Value::nullable($raw, 'created_at', Value::text(...));
        $this->updatedAt = Value::nullable($raw, 'updated_at', Value::text(...));
    }
}
