<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the current order status and its finality.
 *
 * Use the stable key when branching and the supplied name for display.
 *
 * @see ExchangeOrderStatusSummary
 * @see Order
 * @see OrderStatus
 */
final readonly class OrderState extends Record
{
    public int $id;

    public string $key;

    public string $name;

    public ?string $reason;

    public bool $isFinal;

    public bool $isPaymentFlow;

    public bool $isProblem;

    /**
     * Combines the numeric status ID, key and name with three explicit classification
     * flags.
     *
     * A problem state and a final state are read independently so neither classification
     * is inferred from the other.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->key = Value::text($raw->key ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->reason = isset($raw->reason) ? Value::text($raw->reason) : null;
        $this->isFinal = Value::flag($raw->is_final ?? null);
        $this->isPaymentFlow = Value::flag($raw->is_payment_flow ?? null);
        $this->isProblem = Value::flag($raw->is_problem ?? null);
    }
}
