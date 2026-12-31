<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Groups the form, price selection and upload rules for a particular operation.
 *
 * Read currencyFields and amountSide when preparing a request. The endpoint
 * metadata describes the workflow supported by this installation.
 *
 * @see OperationContract
 */
final readonly class OperationRules extends Record
{
    public ?string $quoteEndpoint;

    public ?string $preflightEndpoint;

    public ?string $orderEndpoint;

    /** @var 'give'|null */
    public ?string $amountSide;

    /**
     * @var list<string>|null
     */
    public ?array $currencyFields;

    public ?ExchangeDynamicFields $dynamicFields;

    public ?RateRules $rate;

    public ?FileRules $files;

    /**
     * Keeps the quote, preflight and order addresses independent of the
     * applicable form fields, rate choices and upload policy.
     *
     * An omitted files block leaves upload policy unspecified, including the permission
     * to attach receipts.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->quoteEndpoint = isset($raw->quote_endpoint) ? Value::text($raw->quote_endpoint) : null;
        $this->preflightEndpoint = isset($raw->preflight_endpoint) ? Value::text($raw->preflight_endpoint) : null;
        $this->orderEndpoint = isset($raw->order_endpoint) ? Value::text($raw->order_endpoint) : null;
        $this->amountSide = property_exists($raw, 'amount_side') ? Value::choice($raw->amount_side, ['give']) : null;
        $this->currencyFields = isset($raw->currency_fields) ? Value::items($raw->currency_fields, Value::text(...)) : null;
        $this->dynamicFields = isset($raw->dynamic_fields) ? ExchangeDynamicFields::decode($raw->dynamic_fields) : null;
        $this->rate = isset($raw->rate) ? RateRules::decode($raw->rate) : null;
        $this->files = isset($raw->files) ? FileRules::decode($raw->files) : null;
    }
}
