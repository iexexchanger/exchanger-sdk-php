<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Pairs the caption shown to the customer with its submitted value.
 *
 * Render the label in the selection list and send the value in the order form.
 * For example, a branch code of "007" must keep both leading zeros. Changing
 * it to "7" can also hide a conditional field that depends on this choice.
 *
 * @see ExchangeDynamicField
 * @see IdentityVerificationField
 */
final readonly class FieldOption extends Record
{
    public string $value;

    public string $label;

    /**
     * Checks value and label separately when decoding a choice.
     *
     * A numeric JSON value is rejected because converting it to text could lose the
     * original spelling of the option code.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->value = Value::text($raw->value ?? null);
        $this->label = Value::text($raw->label ?? null);
    }
}
