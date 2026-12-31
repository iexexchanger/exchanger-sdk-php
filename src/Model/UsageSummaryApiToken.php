<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the token and plan to which the usage figures apply.
 *
 * Use the billable flag when interpreting the cost estimate.
 *
 * @see UsageSummary
 */
final readonly class UsageSummaryApiToken extends Record
{
    public ?int $id;

    public ?string $name;

    public ?string $status;

    public ?string $plan;

    public ?bool $billable;

    /**
     * Reads the token's integer ID separately from its optional name, status and plan.
     *
     * An omitted billable flag stays null to distinguish an unknown billing policy from
     * an explicit exemption.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = isset($raw->id) ? Value::integer($raw->id) : null;
        $this->name = isset($raw->name) ? Value::text($raw->name) : null;
        $this->status = isset($raw->status) ? Value::text($raw->status) : null;
        $this->plan = isset($raw->plan) ? Value::text($raw->plan) : null;
        $this->billable = isset($raw->billable) ? Value::flag($raw->billable) : null;
    }
}
