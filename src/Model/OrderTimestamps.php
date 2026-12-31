<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Records milestones reached by an order.
 *
 * An absent completion or archive timestamp means that milestone was not reported.
 *
 * @see Order
 */
final readonly class OrderTimestamps extends Record
{
    public ?string $createdAt;

    public ?string $updatedAt;

    public ?string $startedAt;

    public ?string $completedAt;

    public ?string $archivedAt;

    /**
     * Reads creation, update, start, completion and archival times as individually
     * optional strings.
     *
     * The original timestamps retain their offsets and precision without filling gaps
     * from neighboring milestones.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->createdAt = isset($raw->created_at) ? Value::text($raw->created_at) : null;
        $this->updatedAt = isset($raw->updated_at) ? Value::text($raw->updated_at) : null;
        $this->startedAt = isset($raw->started_at) ? Value::text($raw->started_at) : null;
        $this->completedAt = isset($raw->completed_at) ? Value::text($raw->completed_at) : null;
        $this->archivedAt = isset($raw->archived_at) ? Value::text($raw->archived_at) : null;
    }
}
