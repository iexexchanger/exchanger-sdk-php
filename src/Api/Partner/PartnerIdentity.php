<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Identifies the referral partner and the percentage settings enabled for the account.
 */
final readonly class PartnerIdentity
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param string $name
     * @param string $email
     * @param int $method
     * @param int|float $personalPercent
     * @param int|float $maxPercent
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public int $method,
        public int|float $personalPercent,
        public int|float $maxPercent,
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
            method: $payload->integer('method'),
            personalPercent: $payload->number('personal_percent'),
            maxPercent: $payload->number('max_percent'),
        );
    }
}
