<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes a verification decision and retains its stable status key for application logic.
 */
final readonly class VerificationStatus
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int|null $id
     * @param string $key
     * @param string $label
     * @param bool $finalApproved
     * @param int|null $verificationId
     * @param string|null $verificationUuid
     */
    public function __construct(
        public ?int $id,
        public string $key,
        public string $label,
        public bool $finalApproved,
        public ?int $verificationId,
        public ?string $verificationUuid,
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
            key: $payload->string('key'),
            label: $payload->string('label'),
            finalApproved: $payload->boolean('is_final_approved'),
            verificationId: $payload->nullableInteger('verification_id'),
            verificationUuid: $payload->nullableString('verification_uuid'),
        );
    }
}
