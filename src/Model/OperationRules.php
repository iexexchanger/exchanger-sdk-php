<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Groups the form, price selection and upload rules for a particular operation.
 *
 * Consult it before constructing an order.
 *
 * @see OperationContract
 */
final readonly class OperationRules extends Record
{
    public ?ExchangeDynamicFields $dynamicFields;

    public ?RateRules $rate;

    public ?FileRules $files;

    /**
     * Converts dynamic_fields, rate and files into independently optional rule sets.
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
        $this->dynamicFields = isset($raw->dynamic_fields) ? ExchangeDynamicFields::decode($raw->dynamic_fields) : null;
        $this->rate = isset($raw->rate) ? RateRules::decode($raw->rate) : null;
        $this->files = isset($raw->files) ? FileRules::decode($raw->files) : null;
    }
}
