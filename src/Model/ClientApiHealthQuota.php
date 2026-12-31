<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Summarizes daily and monthly capacity during a health check.
 *
 * The billable indicator determines whether usage can incur a charge.
 *
 * @see ClientApiHealth
 */
final readonly class ClientApiHealthQuota extends Record
{
    public UsagePeriod $day;

    public UsagePeriod $month;

    public bool $billable;

    /**
     * Decodes day and month into separate UsagePeriod instances so each window retains
     * its own counters and reset time.
     *
     * The billable flag requires an explicit decision independent of the reported usage.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->day = UsagePeriod::decode($raw->day ?? null);
        $this->month = UsagePeriod::decode($raw->month ?? null);
        $this->billable = Value::flag($raw->billable ?? null);
    }
}
