<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes one transition in the stored payment history.
 *
 * The timestamp may be unavailable for earlier observations.
 *
 * @see PaymentProgress
 */
final readonly class OrderPaymentTimelineItem extends Record
{
    public string $key;

    public ?int $statusValue;

    public string $state;

    public ?string $occurredAt;

    /**
     * Requires a timeline key and textual state independently of the numeric
     * status_value.
     *
     * Both the status code and occurred_at key accept explicit nulls, allowing a
     * recorded state without a known event time.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->key = Value::text($raw->key ?? null);
        $this->statusValue = Value::nullable($raw, 'status_value', Value::integer(...));
        $this->state = Value::text($raw->state ?? null);
        $this->occurredAt = Value::nullable($raw, 'occurred_at', Value::text(...));
    }
}
