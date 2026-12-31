<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Explains whether a known order operation is currently permitted and authorized.
 *
 * Inspect the reason before prompting the customer to proceed.
 *
 * @see OrderActions
 */
final readonly class OrderAction extends Record
{
    public bool $allowed;

    public ?bool $authorized;

    public ?string $reason;

    public ?string $method;

    public ?string $endpoint;

    public ?stdClass $payload;

    /**
     * Requires an explicit allowed flag and accepts a separate nullable authorized
     * decision.
     *
     * A supplied payload must be a JSON object, preserving the parameters associated
     * with the reported method and endpoint.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->allowed = Value::flag($raw->allowed ?? null);
        $this->authorized = isset($raw->authorized) ? Value::flag($raw->authorized) : null;
        $this->reason = isset($raw->reason) ? Value::text($raw->reason) : null;
        $this->method = isset($raw->method) ? Value::text($raw->method) : null;
        $this->endpoint = isset($raw->endpoint) ? Value::text($raw->endpoint) : null;
        $this->payload = isset($raw->payload) ? Value::object($raw->payload) : null;
    }
}
