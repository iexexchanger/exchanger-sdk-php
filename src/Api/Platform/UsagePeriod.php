<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Platform;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports quota consumption for the server-defined period and reset boundary.
 */
final readonly class UsagePeriod
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int|null $limit
     * @param int $used
     * @param int|null $remaining
     * @param string $resetsAt
     */
    public function __construct(
        public ?int $limit,
        public int $used,
        public ?int $remaining,
        public string $resetsAt,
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
            limit: $payload->nullableInteger('limit'),
            used: $payload->integer('used'),
            remaining: $payload->nullableInteger('remaining'),
            resetsAt: $payload->string('resets_at'),
        );
    }
}
