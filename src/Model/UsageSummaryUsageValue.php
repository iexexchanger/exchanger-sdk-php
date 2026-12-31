<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Counts requests, errors and billable units within one reporting bucket.
 *
 * Divide total duration by requests only when the count is positive.
 *
 * @see UsageSummary
 */
final readonly class UsageSummaryUsageValue extends Record
{
    public ?int $requests;

    public ?int $errors;

    public ?int $billableUnits;

    public ?int $totalDurationMs;

    /**
     * Reads request and error counts independently of the number of billable units.
     *
     * The optional total_duration_ms is retained as an integer total so no averaging or
     * unit conversion changes the reported measurement.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->requests = isset($raw->requests) ? Value::integer($raw->requests) : null;
        $this->errors = isset($raw->errors) ? Value::integer($raw->errors) : null;
        $this->billableUnits = isset($raw->billable_units) ? Value::integer($raw->billable_units) : null;
        $this->totalDurationMs = isset($raw->total_duration_ms) ? Value::integer($raw->total_duration_ms) : null;
    }
}
