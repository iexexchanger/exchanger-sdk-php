<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Platform;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Identifies a versioned API contract and the headers and schemas that describe it.
 */
final readonly class ContractVersion
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $key
     * @param string $version
     * @param string $title
     * @param string $status
     * @param string $stability
     * @param string $description
     * @param list<string> $headers
     * @param list<string> $schemas
     */
    public function __construct(
        public string $key,
        public string $version,
        public string $title,
        public string $status,
        public string $stability,
        public string $description,
        public array $headers,
        public array $schemas,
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
            key: $payload->string('key'),
            version: $payload->string('version'),
            title: $payload->string('title'),
            status: $payload->string('status'),
            stability: $payload->string('stability'),
            description: $payload->string('description'),
            headers: $payload->strings('headers'),
            schemas: $payload->strings('schemas'),
        );
    }
}
