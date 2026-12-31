<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Tracks requests against one quota window.
 *
 * The reset time identifies when a fresh allowance may become available.
 *
 * @see ClientApiHealthQuota
 * @see UsageSummaryQuota
 */
final readonly class UsagePeriod extends Record
{
    public ?int $limit;

    public int $used;

    public ?int $remaining;

    public string $resetsAt;

    /**
     * Requires the request count and reset time for a single quota window.
     *
     * The limit and remaining keys accept explicit nulls so an unspecified allowance is
     * distinguishable from an exhausted one.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->limit = Value::nullable($raw, 'limit', Value::integer(...));
        $this->used = Value::integer($raw->used ?? null);
        $this->remaining = Value::nullable($raw, 'remaining', Value::integer(...));
        $this->resetsAt = Value::text($raw->resets_at ?? null);
    }
}
