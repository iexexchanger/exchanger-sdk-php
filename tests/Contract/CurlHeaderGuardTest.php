<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Internal\Http\CurlHeaderGuard;
use IEXExchanger\Sdk\Internal\Http\ResponseHeaderBudget;
use PHPUnit\Framework\TestCase;

/**
 * Checks the raw cURL header guard before Guzzle receives header lines.
 */
final class CurlHeaderGuardTest extends TestCase
{
    /**
     * Refuses the first header field beyond the configured count.
     */
    public function testRawFieldCountStopsAtTheBoundary(): void
    {
        $guard = new CurlHeaderGuard();
        self::assertFalse($guard->observe("HTTP/1.1 200 OK\r\n"));
        for ($index = 0; $index < ResponseHeaderBudget::MAX_FIELDS; $index++) {
            self::assertFalse($guard->observe('X-Field-'.$index.": value\r\n"));
        }

        self::assertTrue($guard->observe("X-Extra: value\r\n"));
    }

    /**
     * Counts status and framing bytes in the raw limit without overflow.
     */
    public function testRawHeaderBytesStopAtTheExactBoundary(): void
    {
        $guard = new CurlHeaderGuard();
        $status = "HTTP/1.1 200 OK\r\n";
        $prefix = 'X-Wide: ';
        $blankLine = "\r\n";
        $valueBytes = ResponseHeaderBudget::MAX_BYTES
            - strlen($status)
            - strlen($prefix)
            - strlen($blankLine) * 2;

        self::assertFalse($guard->observe($status));
        self::assertFalse($guard->observe($prefix.str_repeat('v', $valueBytes)."\r\n"));
        self::assertFalse($guard->observe($blankLine));
        self::assertTrue($guard->observe("X-Extra: value\r\n"));
    }

    /**
     * Retains only short request diagnostics after a header-limit failure.
     */
    public function testRawHeaderDiagnosticsAreBounded(): void
    {
        $guard = new CurlHeaderGuard();
        $guard->observe("HTTP/2 200\r\n");
        $guard->observe("X-Request-Id: req-safe\r\n");
        $guard->observe('X-Correlation-Id: '.str_repeat('C', 300)."\r\n");
        $guard->observe("Retry-After: 5\r\n");

        $metadata = $guard->metadata();
        self::assertSame(200, $metadata->httpStatus);
        self::assertSame('req-safe', $metadata->requestId);
        self::assertNull($metadata->correlationId);
        self::assertSame('5', $metadata->retryAfter);
        self::assertCount(2, $metadata->headers);
    }
}
