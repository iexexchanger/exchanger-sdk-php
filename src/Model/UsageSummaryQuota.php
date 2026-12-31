<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Groups the daily and monthly request allowances.
 *
 * Check both windows because each can limit additional work independently.
 *
 * @see UsageSummary
 */
final readonly class UsageSummaryQuota extends Record
{
    public UsagePeriod $day;

    public UsagePeriod $month;

    /**
     * Decodes the day and month objects into two distinct UsagePeriod instances.
     *
     * Both windows are required because the daily usage and reset time cannot determine
     * the remaining monthly allowance.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->day = UsagePeriod::decode($raw->day ?? null);
        $this->month = UsagePeriod::decode($raw->month ?? null);
    }
}
