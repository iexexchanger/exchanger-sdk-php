<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api;

use stdClass;

/**
 * Exposes the API envelope metadata and HTTP diagnostics for one response.
 * Gateway responses can omit the envelope and timestamp.
 */
final readonly class ResponseMetadata
{
    public bool $idempotencyReplayed;

    /**
     * Captures the metadata available for a single HTTP response.
     *
     * @param int $httpStatus
     * @param array<array-key, array<array-key, string>> $headers Response header names retain the transport's casing.
     * @param string|null $requestId
     * @param string|null $correlationId
     * @param string|null $timestamp The server's original timestamp.
     * @param string|null $retryAfter The raw Retry-After header, which can contain seconds or an HTTP date.
     * @param stdClass|null $pagination The wire shape is selected by its mode field.
     * @param stdClass|list<mixed>|null $filters The applied filters, including the server's empty array representation.
     * @param list<mixed>|null $sort The applied sort values.
     * @param stdClass|null $summary The operation's list summary, when supplied.
     * @param stdClass|null $envelope The complete meta object, including future extension fields.
     */
    public function __construct(
        public int $httpStatus,
        public array $headers,
        public ?string $requestId = null,
        public ?string $correlationId = null,
        public ?string $timestamp = null,
        public ?string $retryAfter = null,
        public ?stdClass $pagination = null,
        public stdClass|array|null $filters = null,
        public ?array $sort = null,
        public ?stdClass $summary = null,
        public ?stdClass $envelope = null,
    ) {
        $this->idempotencyReplayed = strtolower($this->header('Idempotency-Replayed') ?? '') === 'true';
    }

    /**
     * Looks up the first header value without requiring the transport's casing.
     *
     * @param string $name
     * @return string|null
     */
    public function header(string $name): ?string
    {
        foreach ($this->headers as $header => $values) {
            if (strcasecmp((string) $header, $name) === 0) {
                return $values === [] ? null : reset($values);
            }
        }

        return null;
    }

    /**
     * Finds rate metadata without treating an omitted limit as zero.
     *
     * @return array{limit: string|null, remaining: string|null, reset: string|null}
     */
    public function rateLimit(): array
    {
        return [
            'limit' => $this->header('X-RateLimit-Limit'),
            'remaining' => $this->header('X-RateLimit-Remaining'),
            'reset' => $this->header('X-RateLimit-Reset'),
        ];
    }

    /**
     * Returns quota headers as supplied so callers can distinguish unlimited and unavailable values.
     *
     * @return array{
     *     period: string|null, limit: string|null, used: string|null, remaining: string|null, reset: string|null,
     *     monthLimit: string|null, monthRemaining: string|null, monthReset: string|null
     * }
     */
    public function quota(): array
    {
        return [
            'period' => $this->header('X-Api-Quota-Period'),
            'limit' => $this->header('X-Api-Quota-Limit'),
            'used' => $this->header('X-Api-Quota-Used'),
            'remaining' => $this->header('X-Api-Quota-Remaining'),
            'reset' => $this->header('X-Api-Quota-Reset'),
            'monthLimit' => $this->header('X-Api-Quota-Month-Limit'),
            'monthRemaining' => $this->header('X-Api-Quota-Month-Remaining'),
            'monthReset' => $this->header('X-Api-Quota-Month-Reset'),
        ];
    }
}
