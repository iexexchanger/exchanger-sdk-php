<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Platform;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;
use stdClass;

/**
 * Reports caller-specific API health with diagnostic sections that can evolve independently.
 */
final readonly class ClientApiHealth
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $version
     * @param string $status
     * @param stdClass $client
     * @param stdClass|null $token
     * @param UsageQuota|null $quota
     * @param stdClass|null $security
     * @param stdClass $webhooks
     * @param stdClass $contracts
     * @param string $time
     */
    public function __construct(
        public string $version,
        public string $status,
        public stdClass $client,
        public ?stdClass $token,
        public ?UsageQuota $quota,
        public ?stdClass $security,
        public stdClass $webhooks,
        public stdClass $contracts,
        public string $time,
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
            version: $payload->string('version'),
            status: $payload->string('status'),
            client: $payload->object('client'),
            token: $payload->nullableObject('token'),
            quota: $payload->value('quota') === null ? null : UsageQuota::fromPayload($payload->value('quota'), $metadata),
            security: $payload->nullableObject('security'),
            webhooks: $payload->object('webhooks'),
            contracts: $payload->object('contracts'),
            time: $payload->string('time'),
        );
    }
}
