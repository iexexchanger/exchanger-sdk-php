<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Contains sanitized diagnostics for one HTTP delivery attempt.
 */
final readonly class Attempt
{
    /**
     * Stores the values of this webhook result.
     *
     * @param int $attempt
     * @param string $status
     * @param int|null $responseStatus
     * @param string|null $errorCode
     * @param int|null $durationMs
     * @param string $startedAt
     * @param string|null $finishedAt
     * @param string|null $nextRetryAt
     */
    public function __construct(
        public int $attempt,
        public string $status,
        public ?int $responseStatus,
        public ?string $errorCode,
        public ?int $durationMs,
        public string $startedAt,
        public ?string $finishedAt,
        public ?string $nextRetryAt,
    ) {
    }

    /**
     * Hydrates the model from the corresponding response object.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $data = new Payload($payload, $metadata);

        return new self(
            $data->integer('attempt'),
            $data->string('status'),
            $data->nullableInteger('response_status'),
            $data->nullableString('error_code'),
            $data->nullableInteger('duration_ms'),
            $data->string('started_at'),
            $data->nullableString('finished_at'),
            $data->nullableString('next_retry_at'),
        );
    }
}
