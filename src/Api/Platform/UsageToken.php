<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Platform;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports the public API token details relevant to quota and billing.
 */
final readonly class UsageToken
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param string $name
     * @param string $status
     * @param string $plan
     * @param bool $billable
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $status,
        public string $plan,
        public bool $billable,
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
            status: $payload->string('status'),
            plan: $payload->string('plan'),
            billable: $payload->boolean('billable'),
        );
    }
}
