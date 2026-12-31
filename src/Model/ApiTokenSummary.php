<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the credential that authenticated this call.
 *
 * The owner can compare its scopes and expiration with the permissions required for
 * a workflow.
 *
 * @see Client
 */
final readonly class ApiTokenSummary extends Record
{
    public int $id;

    public string $name;

    /**
     * @var list<string>
     */
    public array $scopes;

    /**
     * @var list<ApiScope>|null
     */
    public ?array $scopeDetails;

    public ApiTokenSummarySecurity $security;

    public ?string $lastUsedAt;

    public ?string $expiresAt;

    /**
     * Reads the integer token ID, name and complete list of scope strings before
     * decoding the security block.
     *
     * When scope_details is supplied, each entry becomes an ApiScope without replacing
     * the original scope names.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->scopes = Value::items($raw->scopes ?? null, Value::text(...));
        $this->scopeDetails = isset($raw->scope_details) ? Value::items($raw->scope_details, ApiScope::decode(...)) : null;
        $this->security = ApiTokenSummarySecurity::decode($raw->security ?? null);
        $this->lastUsedAt = isset($raw->last_used_at) ? Value::text($raw->last_used_at) : null;
        $this->expiresAt = isset($raw->expires_at) ? Value::text($raw->expires_at) : null;
    }
}
