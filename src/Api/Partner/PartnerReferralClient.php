<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Identifies a referred client disclosed to the partner.
 */
final readonly class PartnerReferralClient
{
    /**
     * @param int $id
     * @param string $name
     * @param string $email
     * @param string|null $createdAt
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $createdAt,
    ) {
    }

    /**
     * Decodes only the referral identity fields published by the API.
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
            $payload->integer('id'),
            $payload->string('name'),
            $payload->string('email'),
            $payload->nullableString('created_at'),
        );
    }
}
