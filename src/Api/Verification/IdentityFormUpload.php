<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports the accepted file extensions and size limit for the published identity form.
 */
final readonly class IdentityFormUpload
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $purpose
     * @param string $endpoint
     * @param list<string> $extensions
     * @param int $maxBytes
     */
    public function __construct(
        public string $purpose,
        public string $endpoint,
        public array $extensions,
        public int $maxBytes,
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
            purpose: $payload->string('purpose'),
            endpoint: $payload->string('endpoint'),
            extensions: $payload->strings('extensions'),
            maxBytes: $payload->integer('max_bytes'),
        );
    }
}
