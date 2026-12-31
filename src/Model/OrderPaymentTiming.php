<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Captures the server's payment clock and expiry policy.
 *
 * Use the reported server time to display a countdown without assuming local clock
 * agreement.
 *
 * @see OrderPayment
 */
final readonly class OrderPaymentTiming extends Record
{
    public int $durationSeconds;

    public ?string $startedAt;

    public ?string $expiresAt;

    public ?int $remainingSeconds;

    public bool $active;

    public bool $overdue;

    public string $action;

    public bool $changesStatusOnExpiry;

    public ?string $processedAt;

    public string $source;

    public int $version;

    public bool $isSnapshot;

    public string $serverTime;

    /**
     * Reads the duration and expiry action together with the server's active and overdue
     * flags.
     *
     * Nullable remaining_seconds preserves the distinction between an unavailable
     * countdown and one that has reached zero.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->durationSeconds = Value::integer($raw->duration_seconds ?? null);
        $this->startedAt = Value::nullable($raw, 'started_at', Value::text(...));
        $this->expiresAt = Value::nullable($raw, 'expires_at', Value::text(...));
        $this->remainingSeconds = Value::nullable($raw, 'remaining_seconds', Value::integer(...));
        $this->active = Value::flag($raw->active ?? null);
        $this->overdue = Value::flag($raw->overdue ?? null);
        $this->action = Value::text($raw->action ?? null);
        $this->changesStatusOnExpiry = Value::flag($raw->changes_status_on_expiry ?? null);
        $this->processedAt = Value::nullable($raw, 'processed_at', Value::text(...));
        $this->source = Value::text($raw->source ?? null);
        $this->version = Value::integer($raw->version ?? null);
        $this->isSnapshot = Value::flag($raw->is_snapshot ?? null);
        $this->serverTime = Value::text($raw->server_time ?? null);
    }
}
