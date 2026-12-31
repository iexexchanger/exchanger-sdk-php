<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Summarizes operational conditions such as archival, suspension and automatic
 * payment checks.
 *
 * Consult the action list before changing the order.
 *
 * @see Order
 */
final readonly class OrderFlags extends Record
{
    public bool $isArchive;

    public bool $isFrozen;

    public bool $isNewUser;

    public bool $isAutoCheckPayment;

    /**
     * Requires separate boolean values for archival, frozen state, new-user status and
     * automatic payment checking.
     *
     * Explicit false values survive decoding even when every operational flag is off.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->isArchive = Value::flag($raw->is_archive ?? null);
        $this->isFrozen = Value::flag($raw->is_frozen ?? null);
        $this->isNewUser = Value::flag($raw->is_new_user ?? null);
        $this->isAutoCheckPayment = Value::flag($raw->is_auto_check_payment ?? null);
    }
}
