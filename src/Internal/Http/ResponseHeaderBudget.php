<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use Psr\Http\Message\ResponseInterface;
use SensitiveParameter;

/**
 * Limits the response headers retained by the SDK after transport parsing.
 *
 * The default cURL transport applies these limits to raw header lines before
 * Guzzle materializes them. This second check covers parsed maps returned
 * by Guzzle or an injected PSR-18 transport. Injected transports remain
 * responsible for their own network buffering limits.
 *
 * @internal
 */
final class ResponseHeaderBudget
{
    public const int MAX_BYTES = 65_536;

    public const int MAX_FIELDS = 256;

    public const int MAX_DIAGNOSTIC_VALUE_BYTES = 256;

    /**
     * Counts repeated field values and their names without joining strings.
     *
     * @param array<array-key, array<array-key, string>> $headers
     * @return bool Whether the header map exceeds the accepted limits.
     */
    public static function exceeds(#[SensitiveParameter] array $headers): bool
    {
        $fields = 0;
        $bytes = 0;

        foreach ($headers as $name => $values) {
            if ($values === []) {
                $fields++;
                if ($fields > self::MAX_FIELDS || strlen((string) $name) + 4 > self::MAX_BYTES - $bytes) {
                    return true;
                }

                $bytes += strlen((string) $name) + 4;

                continue;
            }

            foreach ($values as $value) {
                $fields++;
                if ($fields > self::MAX_FIELDS) {
                    return true;
                }

                $fieldBytes = strlen((string) $name) + strlen($value) + 4;
                if ($fieldBytes > self::MAX_BYTES - $bytes) {
                    return true;
                }

                $bytes += $fieldBytes;
            }
        }

        return false;
    }

    /**
     * Keeps the HTTP status and short correlation fields on a header rejection.
     *
     * The complete rejected map must not be copied into an exception because
     * doing so would retain the input that exceeded the policy.
     *
     * @param ResponseInterface $response
     * @return ResponseMetadata
     */
    public static function rejectionMetadata(#[SensitiveParameter] ResponseInterface $response): ResponseMetadata
    {
        $headers = [];
        foreach (['X-Request-Id', 'X-Correlation-Id', 'Retry-After'] as $name) {
            $values = $response->getHeader($name);
            $value = $values[0] ?? null;
            if (is_string($value) && strlen($value) <= self::MAX_DIAGNOSTIC_VALUE_BYTES) {
                $headers[$name] = [$value];
            }
        }

        return new ResponseMetadata(
            httpStatus: $response->getStatusCode(),
            headers: $headers,
            requestId: $headers['X-Request-Id'][0] ?? null,
            correlationId: $headers['X-Correlation-Id'][0] ?? null,
            retryAfter: $headers['Retry-After'][0] ?? null,
        );
    }
}
