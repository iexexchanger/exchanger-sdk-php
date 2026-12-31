<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the moderation decision for a review.
 *
 * Use the publication flag when selecting reviews for a public page.
 *
 * @see Review
 */
final readonly class ReviewStatus extends Record
{
    public int $id;

    public string $name;

    public bool $isPublished;

    /**
     * Binds the numeric moderation ID to the server's display name and publication
     * decision.
     *
     * The is_published field must be a boolean so visibility never depends on
     * interpreting a localized status name.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->isPublished = Value::flag($raw->is_published ?? null);
    }
}
