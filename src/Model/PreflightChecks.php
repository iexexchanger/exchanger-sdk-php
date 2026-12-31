<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Separates local order checks from external verification.
 *
 * A deferred external check may still affect the outcome after submission.
 *
 * @see ExchangeOrderPreflight
 */
final readonly class PreflightChecks extends Record
{
    public string $local;

    public string $external;

    /**
     * Reads the local and external check outcomes as distinct status strings.
     *
     * Requiring both fields preserves a deferred external check even after local
     * validation has passed.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->local = Value::text($raw->local ?? null);
        $this->external = Value::text($raw->external ?? null);
    }
}
