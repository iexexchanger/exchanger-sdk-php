<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Holds the delivery settings and recent health of a webhook destination.
 *
 * A dashboard can compare the fingerprint with its stored configuration
 * without displaying the signing key. Creation and rotation return a
 * SubscriptionSecret with these same fields and a separate key accessor.
 *
 * @see SubscriptionSecret
 *
 * @see Subscriptions
 * @see \IEXExchanger\Sdk\Resources\Subscriptions::get()
 * @see \IEXExchanger\Sdk\Resources\Subscriptions::update()
 */
readonly class WebhookEndpoint extends Record
{
    public ?string $payloadVersion;

    public string $id;

    public string $name;

    public string $url;

    /**
     * @var list<string>
     */
    public array $events;

    public string $status;

    public string $signingAlgorithm;

    public ?string $secretFingerprint;

    public ?int $failureCount;

    public ?string $lastDeliveryAt;

    public ?string $lastSuccessAt;

    public ?string $lastFailureAt;

    public ?string $createdAt;

    public ?string $updatedAt;

    /**
     * Associates the callback URL with the endpoint ID, status, signing algorithm and
     * list of event names.
     *
     * The endpoint may omit its version. A present version must identify the same
     * v2 protocol as the signing algorithm, including on secret rotation.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->payloadVersion = property_exists($raw, 'payload_version')
            ? Value::text($raw->payload_version)
            : null;
        if ($this->payloadVersion !== null && $this->payloadVersion !== 'v2') {
            throw new ProtocolException('Unsupported webhook endpoint payload version.');
        }
        $this->id = Value::text($raw->id ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->url = Value::text($raw->url ?? null);
        $this->events = Value::items($raw->events ?? null, Value::text(...));
        $this->status = Value::text($raw->status ?? null);
        $this->signingAlgorithm = Value::text($raw->signing_algorithm ?? null);
        if ($this->signingAlgorithm !== 'hmac-sha256-v2') {
            throw new ProtocolException('Unsupported webhook endpoint signing algorithm.');
        }
        $this->secretFingerprint = isset($raw->secret_fingerprint) ? Value::text($raw->secret_fingerprint) : null;
        $this->failureCount = isset($raw->failure_count) ? Value::integer($raw->failure_count) : null;
        $this->lastDeliveryAt = isset($raw->last_delivery_at) ? Value::text($raw->last_delivery_at) : null;
        $this->lastSuccessAt = isset($raw->last_success_at) ? Value::text($raw->last_success_at) : null;
        $this->lastFailureAt = isset($raw->last_failure_at) ? Value::text($raw->last_failure_at) : null;
        $this->createdAt = isset($raw->created_at) ? Value::text($raw->created_at) : null;
        $this->updatedAt = isset($raw->updated_at) ? Value::text($raw->updated_at) : null;
    }
}
