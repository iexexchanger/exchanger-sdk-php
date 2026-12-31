<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Pairs an order reference with the payment provider's latest observations.
 *
 * Use it to refresh payment progress independently of the order form.
 *
 * @see \IEXExchanger\Sdk\Resources\Payments::status()
 */
final readonly class ExchangeOrderPaymentStatus extends Record
{
    public ExchangeOrderIdentity $order;

    public PaymentProgress $payment;

    /**
     * Decodes the order reference through ExchangeOrderIdentity and the payment section
     * through PaymentProgress.
     *
     * Requiring both sections keeps each payment observation tied to an identifiable
     * order.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->order = ExchangeOrderIdentity::decode($raw->order ?? null);
        $this->payment = PaymentProgress::decode($raw->payment ?? null);
    }
}
