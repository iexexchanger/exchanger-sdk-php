<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;
use SensitiveParameter;

/**
 * Reports the authenticated client and the balance and token data permitted by the current credentials.
 */
final readonly class ClientProfile
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param string $name
     * @param string $email
     * @param string|null $phone
     * @param string|null $locale
     * @param bool $emailVerified
     * @param bool $accountVerified
     * @param string|null $createdAt
     * @param string|null $lastActivityAt
     * @param AccountBalance|null $balance
     * @param AccountOrderStatistics $orders
     * @param AccountTokenSummary|null $apiToken
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $phone,
        public ?string $locale,
        public bool $emailVerified,
        public bool $accountVerified,
        public ?string $createdAt,
        public ?string $lastActivityAt,
        public ?AccountBalance $balance,
        public AccountOrderStatistics $orders,
        public ?AccountTokenSummary $apiToken,
    ) {
    }

    /**
     * Decodes the result without interpreting server-owned identifiers or presentation values.
     *
     * @internal
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(#[SensitiveParameter] mixed $value, #[SensitiveParameter] ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            id: $payload->integer('id'),
            name: $payload->string('name'),
            email: $payload->string('email'),
            phone: $payload->nullableString('phone'),
            locale: $payload->nullableString('locale'),
            emailVerified: $payload->boolean('is_email_verified'),
            accountVerified: $payload->boolean('is_account_verified'),
            createdAt: $payload->nullableString('created_at'),
            lastActivityAt: $payload->nullableString('last_activity_at'),
            balance: $payload->value('balance') === null
                ? null
                : AccountBalance::fromPayload($payload->value('balance'), $metadata),
            orders: AccountOrderStatistics::fromPayload($payload->value('orders'), $metadata),
            apiToken: $payload->value('api_token') === null
                ? null
                : AccountTokenSummary::fromPayload($payload->value('api_token'), $metadata),
        );
    }
}
