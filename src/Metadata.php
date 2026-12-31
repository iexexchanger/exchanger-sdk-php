<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use IEXExchanger\Sdk\Internal\Redacted;
use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * Preserves HTTP controls alongside the unmodified envelope metadata, including
 * endpoint-specific pagination, filters, summary and future server fields.
 */
final readonly class Metadata implements JsonSerializable
{
    use Redacted;

    public ?string $requestId;
    public ?string $correlationId;
    public ?string $timestamp;
    public ?string $retryAfter;
    public bool $idempotencyReplayed;
    public ?stdClass $pagination;

    /**
     * Falls back to HTTP trace identifiers when a valid JSON envelope is unavailable.
     *
     * The request and correlation identifiers in a valid API reply take priority.
     * A replay is recognized only from an explicit Idempotency-Replayed header.
     *
     * @param int $httpStatus HTTP status observed by the transport.
     * @param array<string, list<string>> $headers Lowercase field names with separate values.
     * @param stdClass $raw Original meta object or an empty object on a transport-level rejection.
     */
    public function __construct(
        public int $httpStatus,
        #[SensitiveParameter] public array $headers = [],
        #[SensitiveParameter] public stdClass $raw = new stdClass(),
    ) {
        $this->requestId = is_string($raw->request_id ?? null) ? $raw->request_id : $this->header('x-request-id');
        $this->correlationId = is_string($raw->correlation_id ?? null) ? $raw->correlation_id : $this->header('x-correlation-id');
        $this->timestamp = is_string($raw->timestamp ?? null) ? $raw->timestamp : null;
        $this->retryAfter = $this->header('retry-after');
        $this->idempotencyReplayed = strtolower($this->header('idempotency-replayed') ?? '') === 'true';
        $this->pagination = ($raw->pagination ?? null) instanceof stdClass ? $raw->pagination : null;
    }

    /**
     * Looks up the first header value case-insensitively. Use the headers
     * property directly when all repeated values are significant.
     *
     * @param string $name Case-insensitive HTTP header name.
     * @return string|null The original value, or null when the field was absent.
     */
    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)][0] ?? null;
    }

    /**
     * Reads the short-term request window without coercing unknown values to
     * numbers. A missing header stays null so clients can distinguish it from zero.
     *
     * @return array{limit:?string, remaining:?string, reset:?string}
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
     * Exposes the active quota and optional monthly allowance exactly as reported.
     *
     * Interpret reset timestamps and the unlimited sentinel only when present.
     * The active period and the monthly window may have different reset dates.
     *
     * @return array{period:?string, limit:?string, used:?string, remaining:?string, reset:?string, monthLimit:?string, monthRemaining:?string, monthReset:?string}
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
