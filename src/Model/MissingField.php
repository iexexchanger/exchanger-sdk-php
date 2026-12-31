<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Locates an unanswered required input in a preflight result.
 *
 * Use its type and message to guide the next form step.
 *
 * @see ExchangeOrderPreflight
 */
final readonly class MissingField extends Record
{
    public string $field;

    public string $type;

    public string $message;

    /**
     * Requires a field reference, expected input type and explanatory message in a
     * single entry.
     *
     * Keeping the type separate lets the caller select the appropriate control without
     * interpreting localized message text.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->field = Value::text($raw->field ?? null);
        $this->type = Value::text($raw->type ?? null);
        $this->message = Value::text($raw->message ?? null);
    }
}
