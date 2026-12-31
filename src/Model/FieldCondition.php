<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Makes a field mandatory when another answer matches a particular stored value.
 *
 * Compare strings exactly so leading zeroes remain significant.
 *
 * @see ExchangeDynamicField
 */
final readonly class FieldCondition extends Record
{
    public string $field;

    public string $value;

    /**
     * Reads the sibling field name and the expected answer as two required strings.
     *
     * Preserving the answer verbatim allows the parent field to test an exact match
     * against the submitted value.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->field = Value::text($raw->field ?? null);
        $this->value = Value::text($raw->value ?? null);
    }
}
