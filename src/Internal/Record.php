<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use JsonSerializable;
use LogicException;
use SensitiveParameter;
use stdClass;

/**
 * Binds a decoded response to its untouched wire object for explicit inspection.
 * Sensitive data may appear at any depth, including in future extension fields.
 *
 * @internal
 * @phpstan-consistent-constructor
 */
abstract readonly class Record implements JsonSerializable
{
    use Redacted;

    /**
     * Retains the JSON object separately from its typed properties.
     *
     * @param stdClass $raw The decoded API object with unknown fields retained.
     * A one-time signing credential is removed before the object reaches this constructor.
     */
    protected function __construct(#[SensitiveParameter] public stdClass $raw)
    {
    }

    /**
     * Rejects lists and scalar values before constructing a specific model.
     *
     * @param mixed $value Candidate object from the response or a nested collection.
     * @return static The concrete resource record with its typed nested values.
     *
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException If the object or one of its fields is malformed.
     */
    final public static function decode(#[SensitiveParameter] mixed $value): static
    {
        return new static(Value::object($value));
    }

    /**
     * Prevents persisting unreviewed response fields through PHP serialization.
     *
     * @return never
     *
     * @throws LogicException Always. Persist only the application fields required by the workflow.
     */
    final public function __serialize(): never
    {
        throw new LogicException('Response models cannot be serialized.');
    }
}
