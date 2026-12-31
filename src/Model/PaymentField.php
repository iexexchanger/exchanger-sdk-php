<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Carries one named payment instruction such as a memo.
 *
 * Present the supplied value exactly and keep its explanatory comment beside it.
 *
 * @see PaymentDetails
 */
final readonly class PaymentField extends Record
{
    public string $key;

    public string $name;

    public string $value;

    public ?string $comment;

    /**
     * Separates the machine key from the display name and the exact text the customer
     * must supply.
     *
     * The comment key allows null when the provider has no additional guidance for this
     * field.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->key = Value::text($raw->key ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->value = Value::text($raw->value ?? null);
        $this->comment = Value::nullable($raw, 'comment', Value::text(...));
    }
}
