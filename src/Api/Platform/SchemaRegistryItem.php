<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Platform;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Identifies one JSON Schema published by the installation.
 */
final readonly class SchemaRegistryItem
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $key
     * @param string $title
     * @param string $version
     * @param string $contract
     * @param string $contentType
     * @param string $endpoint
     */
    public function __construct(
        public string $key,
        public string $title,
        public string $version,
        public string $contract,
        public string $contentType,
        public string $endpoint,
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
            title: $payload->string('title'),
            version: $payload->string('version'),
            contract: $payload->string('contract'),
            contentType: $payload->string('content_type'),
            endpoint: $payload->string('endpoint'),
        );
    }
}
