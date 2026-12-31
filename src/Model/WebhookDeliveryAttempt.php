<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Records the duration and outcome of one HTTP attempt.
 *
 * Group attempts by their parent delivery when diagnosing repeated notifications.
 *
 * @see WebhookDelivery
 */
final readonly class WebhookDeliveryAttempt extends Record
{
    public int $attempt;

    public string $status;

    public ?int $responseStatus;

    public ?string $errorCode;

    public ?int $durationMs;

    public string $startedAt;

    public ?string $finishedAt;

    public ?string $nextRetryAt;

    /**
     * Requires the attempt number, status and start time before reading its outcome.
     *
     * The response_status and error_code keys admit null independently so a transport
     * failure can be recorded without an HTTP status.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->attempt = Value::integer($raw->attempt ?? null);
        $this->status = Value::text($raw->status ?? null);
        $this->responseStatus = Value::nullable($raw, 'response_status', Value::integer(...));
        $this->errorCode = Value::nullable($raw, 'error_code', Value::text(...));
        $this->durationMs = Value::nullable($raw, 'duration_ms', Value::integer(...));
        $this->startedAt = Value::text($raw->started_at ?? null);
        $this->finishedAt = Value::nullable($raw, 'finished_at', Value::text(...));
        $this->nextRetryAt = Value::nullable($raw, 'next_retry_at', Value::text(...));
    }
}
