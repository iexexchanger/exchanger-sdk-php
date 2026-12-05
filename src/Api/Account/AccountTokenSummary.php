<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\Platform\ApiScope;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Identifies the active API token and its granted scopes without exposing credentials.
 */
final readonly class AccountTokenSummary
{
    /**
     * @param int $id
     * @param string $name
     * @param list<string> $scopes
     * @param list<ApiScope> $scopeDetails
     * @param AccountTokenSecurity $security
     * @param string|null $lastUsedAt
     * @param string|null $expiresAt
     */
    public function __construct(
        public int $id,
        public string $name,
        public array $scopes,
        public array $scopeDetails,
        public AccountTokenSecurity $security,
        public ?string $lastUsedAt,
        public ?string $expiresAt,
    ) {
    }

    /**
     * Decodes the stable token summary while retaining scope names as strings.
     *
     * @internal
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            id: $payload->integer('id'),
            name: $payload->string('name'),
            scopes: $payload->strings('scopes'),
            scopeDetails: $payload->map('scope_details', ApiScope::fromPayload(...)),
            security: AccountTokenSecurity::fromPayload($payload->value('security'), $metadata),
            lastUsedAt: $payload->nullableString('last_used_at'),
            expiresAt: $payload->nullableString('expires_at'),
        );
    }
}
