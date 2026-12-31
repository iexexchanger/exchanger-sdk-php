<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Combines the latest state with the order it belongs to.
 *
 * Use the compact summary endpoint when only a public status refresh is needed.
 *
 * @see \IEXExchanger\Sdk\Resources\Orders::status()
 */
final readonly class OrderStatus extends Record
{
    public OrderState $status;

    public Order $order;

    /**
     * Decodes the top-level status as OrderState and the nested order as a full Order.
     *
     * Each section is required, preventing the nested status from silently filling a
     * missing top-level result.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->status = OrderState::decode($raw->status ?? null);
        $this->order = Order::decode($raw->order ?? null);
    }
}
