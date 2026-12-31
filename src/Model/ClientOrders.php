<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Counts the account's active, completed and rejected orders.
 *
 * The last order timestamp can be absent for a new account.
 *
 * @see Client
 */
final readonly class ClientOrders extends Record
{
    public int $total;

    public int $completed;

    public int $rejected;

    public int $active;

    public ?string $lastOrderAt;

    /**
     * Validates total, completed, rejected and active as four independently reported
     * integers.
     *
     * Keeping the supplied total avoids assuming that the three status counts exhaust
     * every order.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->total = Value::integer($raw->total ?? null);
        $this->completed = Value::integer($raw->completed ?? null);
        $this->rejected = Value::integer($raw->rejected ?? null);
        $this->active = Value::integer($raw->active ?? null);
        $this->lastOrderAt = isset($raw->last_order_at) ? Value::text($raw->last_order_at) : null;
    }
}
