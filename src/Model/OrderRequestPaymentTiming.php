<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Separates the initial wait interval from the payment deadline.
 *
 * Honor operator planning requirements before showing an active payment timer.
 *
 * @see OrderPayment
 */
final readonly class OrderRequestPaymentTiming extends Record
{
    public string $mode;

    public bool $isPlanned;

    public bool $requiresOperatorPlan;

    public string $timerStart;

    public int $waitMinutes;

    public int $waitTotalSeconds;

    public ?string $waitStartedAt;

    public ?string $waitExpiresAt;

    public ?int $waitRemainingSeconds;

    public bool $waitOverdue;

    public int $paymentMinutes;

    public int $paymentTotalSeconds;

    public ?string $paymentStartedAt;

    public ?string $paymentExpiresAt;

    public ?int $paymentRemainingSeconds;

    public bool $paymentActive;

    public bool $paymentOverdue;

    public string $paymentDeadlineAction;

    public bool $paymentStatusChangesOnExpiry;

    public ?string $paymentDeadlineProcessedAt;

    public int $paymentDeadlineVersion;

    public string $serverTime;

    /**
     * Decodes the wait and payment windows with separate start times, deadlines and
     * remaining seconds.
     *
     * The required payment_deadline_version identifies the reported deadline
     * configuration even when its processing timestamp is null.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->mode = Value::text($raw->mode ?? null);
        $this->isPlanned = Value::flag($raw->is_planned ?? null);
        $this->requiresOperatorPlan = Value::flag($raw->requires_operator_plan ?? null);
        $this->timerStart = Value::text($raw->timer_start ?? null);
        $this->waitMinutes = Value::integer($raw->wait_minutes ?? null);
        $this->waitTotalSeconds = Value::integer($raw->wait_total_seconds ?? null);
        $this->waitStartedAt = Value::nullable($raw, 'wait_started_at', Value::text(...));
        $this->waitExpiresAt = Value::nullable($raw, 'wait_expires_at', Value::text(...));
        $this->waitRemainingSeconds = Value::nullable($raw, 'wait_remaining_seconds', Value::integer(...));
        $this->waitOverdue = Value::flag($raw->wait_overdue ?? null);
        $this->paymentMinutes = Value::integer($raw->payment_minutes ?? null);
        $this->paymentTotalSeconds = Value::integer($raw->payment_total_seconds ?? null);
        $this->paymentStartedAt = Value::nullable($raw, 'payment_started_at', Value::text(...));
        $this->paymentExpiresAt = Value::nullable($raw, 'payment_expires_at', Value::text(...));
        $this->paymentRemainingSeconds = Value::nullable($raw, 'payment_remaining_seconds', Value::integer(...));
        $this->paymentActive = Value::flag($raw->payment_active ?? null);
        $this->paymentOverdue = Value::flag($raw->payment_overdue ?? null);
        $this->paymentDeadlineAction = Value::text($raw->payment_deadline_action ?? null);
        $this->paymentStatusChangesOnExpiry = Value::flag($raw->payment_status_changes_on_expiry ?? null);
        $this->paymentDeadlineProcessedAt = Value::nullable($raw, 'payment_deadline_processed_at', Value::text(...));
        $this->paymentDeadlineVersion = Value::integer($raw->payment_deadline_version ?? null);
        $this->serverTime = Value::text($raw->server_time ?? null);
    }
}
