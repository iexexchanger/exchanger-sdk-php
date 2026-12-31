<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Defines how many decimal places the payment method accepts.
 *
 * Check the customer's input before quoting instead of rounding it silently.
 *
 * @see PaymentSystem
 */
final readonly class PaymentSystemPrecision extends Record
{
    public ?int $amountDecimal;

    /**
     * Takes the decimal place count directly from amount_decimal when supplied.
     *
     * An explicit integer zero survives decoding and remains distinguishable from an
     * unspecified precision.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->amountDecimal = isset($raw->amount_decimal) ? Value::integer($raw->amount_decimal) : null;
    }
}
