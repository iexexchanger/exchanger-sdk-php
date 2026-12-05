<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes the signature policy and verification state of the current API request.
 */
final readonly class AccountTokenSecurity
{
    /**
     * @param bool $hmacRequired
     * @param bool $hmacVerified
     * @param string $signatureAlgorithm
     */
    public function __construct(
        public bool $hmacRequired,
        public bool $hmacVerified,
        public string $signatureAlgorithm,
    ) {
    }

    /**
     * Reads signature diagnostics without assuming a future algorithm value.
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
            hmacRequired: $payload->boolean('hmac_required'),
            hmacVerified: $payload->boolean('hmac_verified'),
            signatureAlgorithm: $payload->string('signature_algorithm'),
        );
    }
}
