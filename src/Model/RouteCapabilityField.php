<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\RateModes;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the request key and validation rules for one checkout field.
 *
 * Build the control from its schema and submit the answer under the exact key.
 * The field source determines which part of the form owns that answer.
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
     * Rate mode choices always use their published names. Other fields
     * preserve each option's original string or integer representation.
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
        $this->alternatives = isset($raw->alternatives) ? Value::items($raw->alternatives, Value::text(...)) : null;
        $choice = $this->key === 'type_rate' ? RateModes::name(...) : Value::identifier(...);
        $this->allowed = isset($raw->allowed) ? Value::items($raw->allowed, $choice) : null;
        $this->schema = isset($raw->schema) ? Value::container($raw->schema) : null;
    }
}
