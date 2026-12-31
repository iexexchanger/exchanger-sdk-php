<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Records when feedback was submitted and last updated.
 *
 * These dates belong to the review and can differ from order completion.
 *
 * @see Review
 */
final readonly class ReviewTimestamps extends Record
{
    public ?string $createdAt;

    public ?string $updatedAt;

    /**
     * Reads created_at and updated_at separately from the review's timestamps object.
     *
     * An omitted update time stays null instead of copying the original submission date.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->createdAt = isset($raw->created_at) ? Value::text($raw->created_at) : null;
        $this->updatedAt = isset($raw->updated_at) ? Value::text($raw->updated_at) : null;
    }
}
