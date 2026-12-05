<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports the attribution link and creation time associated with the partner account.
 */
final readonly class PartnerReferralLink
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int|null $id
     * @param string|null $code
     * @param string|null $url
     * @param string|null $createdAt
     */
    public function __construct(
        public ?int $id,
        public ?string $code,
        public ?string $url,
        public ?string $createdAt,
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
            id: $payload->nullableInteger('id'),
            code: $payload->nullableString('code'),
            url: $payload->nullableString('url'),
            createdAt: $payload->nullableString('created_at'),
        );
    }
}
