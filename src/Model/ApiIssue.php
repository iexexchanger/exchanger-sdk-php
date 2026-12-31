<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes a single validation or business rule failure.
 *
 * Use the stable code for application logic and the field path to locate the
 * affected control.
 *
 * @see ExchangeOrderPreflight
 */
final readonly class ApiIssue extends Record
{
    public ?string $field;

    public string $code;

    public string $message;

    public ?string $severity;

    /**
     * @var stdClass|array<mixed>|null
     */
    public stdClass|array|null $meta;

    /**
     * Associates a required code and message with a field that may explicitly be null
     * for a general issue.
     *
     * Optional meta accepts either an object or a list so structured diagnostics keep
     * their original shape.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->field = Value::nullable($raw, 'field', Value::text(...));
        $this->code = Value::text($raw->code ?? null);
        $this->message = Value::text($raw->message ?? null);
        $this->severity = isset($raw->severity) ? Value::text($raw->severity) : null;
        $this->meta = isset($raw->meta) ? Value::container($raw->meta) : null;
    }
}
