<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Tells a checkout how to present the provider’s chosen payment method.
 *
 * Open the hosted page when checkoutUrl is present. For a direct transfer, show
 * the account together with the returned fields in their original order. Some
 * providers require a memo to associate the transfer with the customer’s order.
 *
 * @see ExchangePaymentInstructions
 */
final readonly class PaymentDetails extends Record
{
    public ?string $checkoutUrl;

    public ?string $account;

    public ?string $memo;

    public ?string $bank;

    /**
     * @var list<PaymentField>|null
     */
    public ?array $fields;

    /**
     * Requires exactly one of checkout_url and account to select the payment instruction
     * format.
     *
     * An account instruction must include the fields list, which can be empty when no
     * additional values are needed.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->checkoutUrl = isset($raw->checkout_url) ? Value::text($raw->checkout_url) : null;
        $this->account = isset($raw->account) ? Value::text($raw->account) : null;
        $this->memo = isset($raw->memo) ? Value::text($raw->memo) : null;
        $this->bank = isset($raw->bank) ? Value::text($raw->bank) : null;
        $this->fields = isset($raw->fields) ? Value::items($raw->fields, PaymentField::decode(...)) : null;
        if (($this->checkoutUrl === null) === ($this->account === null)) {
            throw new ProtocolException('Expected checkout or account instructions.');
        }
        if ($this->account !== null && $this->fields === null) {
            throw new ProtocolException('Missing account instruction fields.');
        }
    }
}
