<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Summarizes the operational checks for an authenticated integration.
 *
 * Inspect individual sections when the overall status reports a problem.
 *
 * @see \IEXExchanger\Sdk\Resources\System::health()
 */
final readonly class ClientApiHealth extends Record
{
    public string $version;

    public string $status;

    public stdClass $client;

    public ?stdClass $token;

    public ?stdClass $security;

    public ?ClientApiHealthQuota $quota;

    public stdClass $webhooks;

    public stdClass $contracts;

    public string $time;

    /**
     * Requires the client, webhooks and contracts sections as JSON objects together with
     * the version, status and server time.
     *
     * The token, security and quota keys must also exist, but each can explicitly carry
     * null.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->version = Value::text($raw->version ?? null);
        $this->status = Value::text($raw->status ?? null);
        $this->client = Value::object($raw->client ?? null);
        $this->token = Value::nullable($raw, 'token', Value::object(...));
        $this->security = Value::nullable($raw, 'security', Value::object(...));
        $this->quota = Value::nullable($raw, 'quota', ClientApiHealthQuota::decode(...));
        $this->webhooks = Value::object($raw->webhooks ?? null);
        $this->contracts = Value::object($raw->contracts ?? null);
        $this->time = Value::text($raw->time ?? null);
    }
}
