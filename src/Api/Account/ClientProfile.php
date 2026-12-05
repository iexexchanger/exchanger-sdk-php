<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;
use stdClass;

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
     * @param bool|null $emailVerified
     * @param bool|null $accountVerified
     * @param string|null $createdAt
     * @param string|null $lastActivityAt
     * @param stdClass|null $balance
     * @param stdClass $orders
     * @param stdClass|null $apiToken
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $phone,
        public ?string $locale,
        public ?bool $emailVerified,
        public ?bool $accountVerified,
        public ?string $createdAt,
        public ?string $lastActivityAt,
        public ?stdClass $balance,
        public stdClass $orders,
        public ?stdClass $apiToken,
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
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            id: $payload->integer('id'),
            name: $payload->string('name'),
            email: $payload->string('email'),
            phone: $payload->nullableString('phone'),
            locale: $payload->nullableString('locale'),
            emailVerified: $payload->nullableBoolean('is_email_verified'),
            accountVerified: $payload->nullableBoolean('is_account_verified'),
            createdAt: $payload->nullableString('created_at'),
            lastActivityAt: $payload->nullableString('last_activity_at'),
            balance: $payload->nullableObject('balance'),
            orders: $payload->object('orders'),
            apiToken: $payload->nullableObject('api_token'),
        );
    }
}
