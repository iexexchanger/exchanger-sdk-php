<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Platform;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports the API token quotas for the current day and month.
 */
final readonly class UsageQuota
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param UsagePeriod $day
     * @param UsagePeriod $month
     */
    public function __construct(
        public UsagePeriod $day,
        public UsagePeriod $month,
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
            day: UsagePeriod::fromPayload($payload->value('day'), $metadata),
            month: UsagePeriod::fromPayload($payload->value('month'), $metadata),
        );
    }
}
