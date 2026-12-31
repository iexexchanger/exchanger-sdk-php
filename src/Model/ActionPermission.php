<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Indicates whether the current verification state permits one specific action.
 *
 * Refresh the action list when the review status changes.
 *
 * @see VerificationActions
 */
final readonly class ActionPermission extends Record
{
    public bool $allowed;

    /**
     * Reads the allowed decision as a literal JSON boolean.
     *
     * Requiring an explicit value prevents a missing decision from looking like a
     * denial.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->allowed = Value::flag($raw->allowed ?? null);
    }
}
