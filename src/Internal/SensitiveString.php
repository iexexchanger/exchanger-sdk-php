<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use LogicException;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * Stores a secret without exposing its bytes through object diagnostics.
 *
 * The native wrapper also hides its value from var_export(). Serialization is
 * prohibited because a redacted value cannot be restored safely as a secret.
 *
 * @internal
 */
final readonly class SensitiveString
{
    private SensitiveParameterValue $value;

    /**
     * Wraps the exact supplied bytes without normalization.
     *
     * @param string $value
     */
    public function __construct(#[SensitiveParameter] string $value)
    {
        $this->value = new SensitiveParameterValue($value);
    }

    /**
     * Reveals the secret only to code that explicitly needs to authenticate.
     *
     * @return string
     */
    public function reveal(): string
    {
        $value = $this->value->getValue();
        if (!is_string($value)) {
            throw new LogicException('The stored secret has an invalid type.');
        }

        return $value;
    }

    /**
     * Omits the secret from var_dump() and print_r().
     *
     * @return array<never, never>
     */
    public function __debugInfo(): array
    {
        return [];
    }

    /**
     * Rejects serialized snapshots because they could disclose or lose a secret.
     *
     * @return array<never, never>
     *
     * @throws LogicException Always.
     */
    public function __serialize(): array
    {
        throw new LogicException('Secrets cannot be serialized.');
    }
}
