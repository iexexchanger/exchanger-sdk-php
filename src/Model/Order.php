<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Represents an existing exchange order.
 *
 * Use its public ID to read status and actions, and keep the customer's requisites
 * out of application logs.
 *
 * @see OrderStatus
 * @see \IEXExchanger\Sdk\Resources\Exchange::submit()
 * @see \IEXExchanger\Sdk\Resources\History::get()
 * @see \IEXExchanger\Sdk\Resources\History::list()
 */
final readonly class Order extends Record
{
    public int $id;

    public string $publicId;

    public ?string $trackingId;

    public ?CashHandoverSnapshot $cashHandover;

    public OrderState $status;

    public OrderAmounts $amounts;

    public ?OrderCurrencies $currencies;

    public ?OrderDirection $direction;

    public ?OrderCustomer $customer;

    public ?OrderPayment $payment;

    public ?OrderFlags $flags;

    public ?OrderTimestamps $timestamps;

    /**
     * Reads the numeric ID and public reference together with a required status and
     * amount breakdown.
     *
     * An optional cash_handover block becomes a CashHandoverSnapshot, keeping the
     * recorded arrangement separate from the route's current settings.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->publicId = Value::text($raw->public_id ?? null);
        $this->trackingId = Value::nullable($raw, 'tracking_id', Value::text(...));
        $this->cashHandover = isset($raw->cash_handover) ? CashHandoverSnapshot::decode($raw->cash_handover) : null;
        $this->status = OrderState::decode($raw->status ?? null);
        $this->amounts = OrderAmounts::decode($raw->amounts ?? null);
        $this->currencies = isset($raw->currencies) ? OrderCurrencies::decode($raw->currencies) : null;
        $this->direction = isset($raw->direction) ? OrderDirection::decode($raw->direction) : null;
        $this->customer = isset($raw->customer) ? OrderCustomer::decode($raw->customer) : null;
        $this->payment = isset($raw->payment) ? OrderPayment::decode($raw->payment) : null;
        $this->flags = isset($raw->flags) ? OrderFlags::decode($raw->flags) : null;
        $this->timestamps = isset($raw->timestamps) ? OrderTimestamps::decode($raw->timestamps) : null;
    }
}
