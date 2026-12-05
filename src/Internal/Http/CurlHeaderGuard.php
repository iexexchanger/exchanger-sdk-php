<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use SensitiveParameter;

/**
 * Counts incoming cURL header bytes before Guzzle builds a response map.
 *
 * Only short correlation fields are retained for a rejected response. Raw
 * callback data may include confidential server values and is never logged.
 *
 * @internal
 */
final class CurlHeaderGuard
{
    private int $bytes = 0;

    private int $fields = 0;

    private int $httpStatus = 0;

    private ?string $requestId = null;

    private ?string $correlationId = null;

    private ?string $retryAfter = null;

    /**
     * Checks a received header line before the Guzzle parser sees it.
     *
     * @param string $line
     * @return bool Whether the raw transfer must be aborted.
     */
    public function observe(#[SensitiveParameter] string $line): bool
    {
        $length = strlen($line);
        if ($length > ResponseHeaderBudget::MAX_BYTES - $this->bytes) {
            return true;
        }

        $this->bytes += $length;
        if ($line === "\r\n" || $line === "\n" || $line === "\r") {
            return false;
        }

        if (preg_match('/\AHTTP\/[0-9.]+[ \t]+([0-9]{3})(?:[ \t]|\r|\n|\z)/', $line, $matches) === 1) {
            $this->httpStatus = (int) $matches[1];
            $this->requestId = null;
            $this->correlationId = null;
            $this->retryAfter = null;

            return false;
        }

        $this->fields++;
        if ($this->fields > ResponseHeaderBudget::MAX_FIELDS) {
            return true;
        }

        $this->requestId = self::diagnosticValue($line, 'X-Request-Id:') ?? $this->requestId;
        $this->correlationId = self::diagnosticValue($line, 'X-Correlation-Id:') ?? $this->correlationId;
        $this->retryAfter = self::diagnosticValue($line, 'Retry-After:') ?? $this->retryAfter;

        return false;
    }

    /**
     * Builds a bounded response diagnostic without retaining raw header lines.
     *
     * @return ResponseMetadata
     */
    public function metadata(): ResponseMetadata
    {
        $headers = [];
        foreach ([
            'X-Request-Id' => $this->requestId,
            'X-Correlation-Id' => $this->correlationId,
            'Retry-After' => $this->retryAfter,
        ] as $name => $value) {
            if ($value !== null) {
                $headers[$name] = [$value];
            }
        }

        return new ResponseMetadata(
            httpStatus: $this->httpStatus,
            headers: $headers,
            requestId: $this->requestId,
            correlationId: $this->correlationId,
            retryAfter: $this->retryAfter,
        );
    }

    /**
     * Reads a named field only when its diagnostic value is short enough.
     *
     * @param string $line
     * @param string $prefix
     * @return string|null
     */
    private static function diagnosticValue(#[SensitiveParameter] string $line, string $prefix): ?string
    {
        if (stripos($line, $prefix) !== 0) {
            return null;
        }

        $value = trim(substr($line, strlen($prefix)));

        return strlen($value) <= ResponseHeaderBudget::MAX_DIAGNOSTIC_VALUE_BYTES ? $value : null;
    }
}
