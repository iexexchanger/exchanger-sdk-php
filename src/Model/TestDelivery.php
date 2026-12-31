<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies a delivery scheduled for a sample event.
 *
 * Use its delivery ID to inspect the receiver's response or diagnose a blocked
 * retry.
 *
 * @see WebhookTestResult
 */
final readonly class TestDelivery extends Record
{
    public string $payloadVersion;

    public string $signatureVersion;

    public null $retryBlockedReason;

    public string $id;

    public string $status;

    public string $endpointId;

    /**
     * Associates the scheduled delivery with endpoint_id and reads the payload and
     * signature versions separately.
     *
     * Each newly scheduled test delivery must advertise v2 for both fields and
     * explicitly set retry_blocked_reason to null.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->payloadVersion = Value::text($raw->payload_version ?? null);
        $this->signatureVersion = Value::text($raw->signature_version ?? null);
        if ($this->payloadVersion !== 'v2' || $this->signatureVersion !== 'v2') {
            throw new ProtocolException('Unsupported webhook test delivery protocol version.');
        }
        $this->retryBlockedReason = Value::nothing(Value::required($raw, 'retry_blocked_reason'));
        $this->id = Value::text($raw->id ?? null);
        $this->status = Value::text($raw->status ?? null);
        $this->endpointId = Value::text($raw->endpoint_id ?? null);
    }
}
