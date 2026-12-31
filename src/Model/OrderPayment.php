<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Summarizes payment preparation, timing and provider state.
 *
 * An issued destination alone provides no evidence of settlement.
 *
 * @see Order
 */
final readonly class OrderPayment extends Record
{
    public ?string $merchantProvider;

    public ?string $merchantStatus;

    public ?string $paymentAddress;

    public bool $isWalletIssued;

    public OrderPaymentTiming $timing;

    public ?OrderRequestPaymentTiming $requestTiming;

    /**
     * Decodes the main timing block and requires the is_wallet_issued decision even when
     * no address is supplied.
     *
     * A separate request_timing object becomes OrderRequestPaymentTiming to preserve
     * planning and waiting information.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->merchantProvider = isset($raw->merchant_provider) ? Value::text($raw->merchant_provider) : null;
        $this->merchantStatus = isset($raw->merchant_status) ? Value::text($raw->merchant_status) : null;
        $this->paymentAddress = isset($raw->payment_address) ? Value::text($raw->payment_address) : null;
        $this->isWalletIssued = Value::flag($raw->is_wallet_issued ?? null);
        $this->timing = OrderPaymentTiming::decode($raw->timing ?? null);
        $this->requestTiming = isset($raw->request_timing) ? OrderRequestPaymentTiming::decode($raw->request_timing) : null;
    }
}
