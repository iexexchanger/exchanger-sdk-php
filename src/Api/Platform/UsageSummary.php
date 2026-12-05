<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Platform;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;
use stdClass;

/**
 * Combines quota and billing summaries with the server-defined usage buckets.
 */
final readonly class UsageSummary
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param UsageToken|null $apiToken
     * @param UsageQuota|null $quota
     * @param UsageBilling|null $billing
     * @param stdClass|array{} $usage
     */
    public function __construct(
        public ?UsageToken $apiToken,
        public ?UsageQuota $quota,
        public ?UsageBilling $billing,
        public stdClass|array $usage,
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
            apiToken: $payload->value('api_token') === null ? null : UsageToken::fromPayload($payload->value('api_token'), $metadata),
            quota: $payload->value('quota') === null ? null : UsageQuota::fromPayload($payload->value('quota'), $metadata),
            billing: $payload->value('billing') === null ? null : UsageBilling::fromPayload($payload->value('billing'), $metadata),
            usage: $payload->value('usage') === [] ? [] : $payload->object('usage'),
        );
    }
}
