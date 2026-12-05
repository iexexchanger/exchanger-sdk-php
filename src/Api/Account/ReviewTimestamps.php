<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Preserves the published review timestamps, including absent dates.
 */
final readonly class ReviewTimestamps
{
    /**
     * @param string|null $createdAt
     * @param string|null $updatedAt
     */
    public function __construct(public ?string $createdAt, public ?string $updatedAt)
    {
    }

    /**
     * Reads the timestamp object without converting time zones or precision.
     *
     * @internal
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            $payload->nullableString('created_at'),
            $payload->nullableString('updated_at'),
        );
    }
}
