<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Platform;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes a permission, its risk level, and the endpoints that require it.
 */
final readonly class ApiScope
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $scope
     * @param string $group
     * @param string $title
     * @param string $description
     * @param string $risk
     * @param bool $grantable
     * @param list<string> $endpoints
     */
    public function __construct(
        public string $scope,
        public string $group,
        public string $title,
        public string $description,
        public string $risk,
        public bool $grantable,
        public array $endpoints,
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
            scope: $payload->string('scope'),
            group: $payload->string('group'),
            title: $payload->string('title'),
            description: $payload->string('description'),
            risk: $payload->string('risk'),
            grantable: $payload->boolean('grantable'),
            endpoints: $payload->strings('endpoints'),
        );
    }
}
