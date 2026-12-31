<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Represents an event in the installation's outbound history.
 *
 * Several endpoint deliveries can share this ID, each with an independent attempt
 * history.
 *
 * @see \IEXExchanger\Sdk\Resources\Notifications::event()
 * @see \IEXExchanger\Sdk\Resources\Notifications::events()
 */
final readonly class WebhookEvent extends Record
{
    public string $id;

    public string $type;

    public ?stdClass $resource;

    public string $status;

    public ?string $requestId;

    public ?string $correlationId;

    public ?string $idempotencyKey;

    public WebhookEventPayload $payload;

    public int $deliveriesCount;

    /**
     * @var list<WebhookDelivery>|null
     */
    public ?array $deliveries;

    public ?string $createdAt;

    /**
     * Decodes the recorded payload independently of the optional list of WebhookDelivery
     * objects.
     *
     * The required deliveries_count is retained even when the response omits individual
     * deliveries.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::text($raw->id ?? null);
        $this->type = Value::text($raw->type ?? null);
        $this->resource = isset($raw->resource) ? Value::object($raw->resource) : null;
        $this->status = Value::text($raw->status ?? null);
        $this->requestId = isset($raw->request_id) ? Value::text($raw->request_id) : null;
        $this->correlationId = isset($raw->correlation_id) ? Value::text($raw->correlation_id) : null;
        $this->idempotencyKey = isset($raw->idempotency_key) ? Value::text($raw->idempotency_key) : null;
        $this->payload = WebhookEventPayload::decode($raw->payload ?? null);
        $this->deliveriesCount = Value::integer($raw->deliveries_count ?? null);
        $this->deliveries = isset($raw->deliveries) ? Value::items($raw->deliveries, WebhookDelivery::decode(...)) : null;
        $this->createdAt = isset($raw->created_at) ? Value::text($raw->created_at) : null;
    }
}
