<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Defines an expected request field, its source and allowed alternatives.
 *
 * Use the field key when transferring the customer's answer.
 *
 * @see RouteCapabilities
 */
final readonly class RouteCapabilityField extends Record
{
    public string $key;

    public bool $required;

    public string $type;

    public string $source;

    /**
     * @var list<string>|null
     */
    public ?array $aliases;

    /**
     * @var list<string>|null
     */
    public ?array $alternatives;

    /**
     * @var list<string|int>|null
     */
    public ?array $allowed;

    /**
     * @var stdClass|array<mixed>|null
     */
    public stdClass|array|null $schema;

    /**
     * Reads the field's key, type and source together with its required flag.
     *
     * Entries in allowed retain their integer or string representation so a numeric code
     * cannot silently replace a textual option.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->key = Value::text($raw->key ?? null);
        $this->required = Value::flag($raw->required ?? null);
        $this->type = Value::text($raw->type ?? null);
        $this->source = Value::text($raw->source ?? null);
        $this->aliases = isset($raw->aliases) ? Value::items($raw->aliases, Value::text(...)) : null;
        $this->alternatives = isset($raw->alternatives) ? Value::items($raw->alternatives, Value::text(...)) : null;
        $this->allowed = isset($raw->allowed) ? Value::items($raw->allowed, Value::identifier(...)) : null;
        $this->schema = isset($raw->schema) ? Value::container($raw->schema) : null;
    }
}
