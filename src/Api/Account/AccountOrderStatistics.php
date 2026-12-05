<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Summarizes the authenticated client's exchange orders and latest order time.
 */
final readonly class AccountOrderStatistics
{
    /**
     * @param int $total
     * @param int $completed
     * @param int $rejected
     * @param int $active
     * @param string|null $lastOrderAt
     */
    public function __construct(
        public int $total,
        public int $completed,
        public int $rejected,
        public int $active,
        public ?string $lastOrderAt,
    ) {
    }

    /**
     * Decodes the counters and preserves the server's timestamp representation.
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
            total: $payload->integer('total'),
            completed: $payload->integer('completed'),
            rejected: $payload->integer('rejected'),
            active: $payload->integer('active'),
            lastOrderAt: $payload->nullableString('last_order_at'),
        );
    }
}
