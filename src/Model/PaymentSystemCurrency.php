<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Provides the base currency identity behind a payment method.
 *
 * The currency sign is intended for display beside an amount.
 *
 * @see PaymentSystem
 */
final readonly class PaymentSystemCurrency extends Record
{
    public ?int $id;

    public ?string $code;

    public ?string $sign;

    /**
     * Keeps an optional numeric currency identifier separate from the display code and
     * sign.
     *
     * A missing sign leaves the property null instead of substituting the currency code.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = isset($raw->id) ? Value::integer($raw->id) : null;
        $this->code = isset($raw->code) ? Value::text($raw->code) : null;
        $this->sign = isset($raw->sign) ? Value::text($raw->sign) : null;
    }
}
