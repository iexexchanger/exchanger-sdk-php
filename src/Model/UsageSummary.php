<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Combines account limits, estimated charges and request totals for the active
 * token.
 *
 * Examine endpoint usage to locate unexpectedly expensive polling.
 *
 * @see \IEXExchanger\Sdk\Resources\System::usage()
 */
final readonly class UsageSummary extends Record
{
    public ?UsageSummaryApiToken $apiToken;

    public ?UsageSummaryQuota $quota;

    public ?UsageSummaryBilling $billing;

    /**
     * @var array<array-key, UsageSummaryUsageValue>|null
     */
    public ?array $usage;

    /**
     * Preserves each usage bucket's original key while decoding its counters into a
     * UsageSummaryUsageValue.
     *
     * The api_token, quota and billing sections are optional and remain independent of
     * the reported activity.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->apiToken = isset($raw->api_token) ? UsageSummaryApiToken::decode($raw->api_token) : null;
        $this->quota = isset($raw->quota) ? UsageSummaryQuota::decode($raw->quota) : null;
        $this->billing = isset($raw->billing) ? UsageSummaryBilling::decode($raw->billing) : null;
        $this->usage = isset($raw->usage) ? Value::entries($raw->usage, UsageSummaryUsageValue::decode(...)) : null;
    }
}
