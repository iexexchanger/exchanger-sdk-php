<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Summarizes a referred customer’s orders.
 *
 * A missing completion time can be expected when every order is still pending.
 *
 * @see PartnerReferral
 */
final readonly class PartnerReferralOrders extends Record
{
    public int $total;

    public int $completed;

    public ?string $lastCompletedAt;

    /**
     * Requires the total and completed order counts as separate integers.
     *
     * An omitted last_completed_at leaves the date unknown without changing either
     * reported count.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->total = Value::integer($raw->total ?? null);
        $this->completed = Value::integer($raw->completed ?? null);
        $this->lastCompletedAt = isset($raw->last_completed_at) ? Value::text($raw->last_completed_at) : null;
    }
}
