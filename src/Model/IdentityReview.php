<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Contains the review decision's timestamp, reason and optional comment.
 *
 * Keep the reviewer feedback visible only to the account owner.
 *
 * @see IdentityVerification
 */
final readonly class IdentityReview extends Record
{
    public ?string $reason;

    public ?string $comment;

    public ?string $reviewedAt;

    /**
     * Maps the reviewer's reason and comment to separate nullable strings.
     *
     * A supplied reviewed_at value is kept as text so the timing of a decision remains
     * available even without written feedback.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->reason = isset($raw->reason) ? Value::text($raw->reason) : null;
        $this->comment = isset($raw->comment) ? Value::text($raw->comment) : null;
        $this->reviewedAt = isset($raw->reviewed_at) ? Value::text($raw->reviewed_at) : null;
    }
}
