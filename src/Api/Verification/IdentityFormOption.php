<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Represents a selectable value published in an identity verification form.
 */
final readonly class IdentityFormOption
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $label
     * @param string $value
     */
    public function __construct(
        public string $label,
        public string $value,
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
            label: $payload->string('label'),
            value: $payload->string('value'),
        );
    }
}
