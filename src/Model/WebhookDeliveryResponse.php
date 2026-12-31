<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Captures the HTTP status and latency reported for a callback.
 *
 * Receiver response bodies may be withheld, so use the status to guide diagnosis.
 *
 * @see WebhookDelivery
 */
final readonly class WebhookDeliveryResponse extends Record
{
    public ?int $status;

    public null $body;

    public ?int $durationMs;

    /**
     * Reads the optional integer HTTP status and elapsed milliseconds from the receiver
     * diagnostics.
     *
     * The body field must be present and null, preventing the delivery record from
     * exposing receiver content.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->status = isset($raw->status) ? Value::integer($raw->status) : null;
        $this->body = Value::nothing(Value::required($raw, 'body'));
        $this->durationMs = isset($raw->duration_ms) ? Value::integer($raw->duration_ms) : null;
    }
}
