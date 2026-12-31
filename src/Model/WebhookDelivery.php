<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Tracks attempts to deliver one event to a subscribed endpoint.
 *
 * Check the latest response, scheduled retry and any blocking reason before retrying
 * manually.
 *
 * @see WebhookEvent
 * @see \IEXExchanger\Sdk\Resources\Notifications::deliveries()
 * @see \IEXExchanger\Sdk\Resources\Notifications::delivery()
 * @see \IEXExchanger\Sdk\Resources\Notifications::retry()
 */
final readonly class WebhookDelivery extends Record
{
    public ?string $payloadVersion;

    public ?string $signatureVersion;

    public ?string $retryBlockedReason;

    public string $id;

    public string $status;

    public int $attempt;

    public ?stdClass $endpoint;

    public ?stdClass $event;

    public ?stdClass $request;

    public ?WebhookDeliveryResponse $response;

    /**
     * @var list<WebhookDeliveryAttempt>|null
     */
    public ?array $attempts;

    public ?stdClass $error;

    public ?string $nextRetryAt;

    public ?string $deliveredAt;

    /**
     * Binds the current attempt count to the delivery ID and decodes any supplied
     * attempt history separately.
     *
     * The payload_version, signature_version and retry_blocked_reason keys must be
     * present even when their values are null. Retired deliveries retain those
     * null markers so the caller can distinguish them from active v2 records.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->payloadVersion = Value::nullable($raw, 'payload_version', Value::text(...));
        $this->signatureVersion = Value::nullable($raw, 'signature_version', Value::text(...));
        if (!in_array($this->payloadVersion, ['v2', null], true)
            || !in_array($this->signatureVersion, ['v2', null], true)) {
            throw new ProtocolException('Unsupported webhook delivery protocol version.');
        }
        $this->retryBlockedReason = Value::nullable($raw, 'retry_blocked_reason', Value::text(...));
        $this->id = Value::text($raw->id ?? null);
        $this->status = Value::text($raw->status ?? null);
        $this->attempt = Value::integer($raw->attempt ?? null);
        $this->endpoint = Value::nullable($raw, 'endpoint', Value::object(...));
        $this->event = Value::nullable($raw, 'event', Value::object(...));
        $this->request = isset($raw->request) ? Value::object($raw->request) : null;
        $this->response = isset($raw->response) ? WebhookDeliveryResponse::decode($raw->response) : null;
        $this->attempts = isset($raw->attempts) ? Value::items($raw->attempts, WebhookDeliveryAttempt::decode(...)) : null;
        $this->error = isset($raw->error) ? Value::object($raw->error) : null;
        $this->nextRetryAt = isset($raw->next_retry_at) ? Value::text($raw->next_retry_at) : null;
        $this->deliveredAt = isset($raw->delivered_at) ? Value::text($raw->delivered_at) : null;
    }
}
