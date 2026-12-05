<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Psr7\Response as HttpResponse;
use GuzzleHttp\Psr7\Utils;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Http\ResponseDecoder;
use IEXExchanger\Sdk\Internal\Http\ResponseHeaderBudget;
use PHPUnit\Framework\TestCase;

/**
 * Checks the response-header limits independently of transport buffering.
 */
final class ResponseHeaderBudgetTest extends TestCase
{
    /**
     * Counts repeated values as separate fields, including the exact limit.
     */
    public function testRepeatedHeaderFieldsRespectTheCountBoundary(): void
    {
        $headers = ['X-Repeated' => array_fill(0, ResponseHeaderBudget::MAX_FIELDS, 'value')];
        self::assertFalse(ResponseHeaderBudget::exceeds($headers));

        $headers['X-Extra'] = ['value'];
        self::assertTrue(ResponseHeaderBudget::exceeds($headers));
    }

    /**
     * Includes header names and framing in the aggregate byte count.
     */
    public function testHeaderBytesRespectTheExactBoundary(): void
    {
        $overhead = strlen('X-Wide') + 4;
        $headers = ['X-Wide' => [str_repeat('v', ResponseHeaderBudget::MAX_BYTES - $overhead)]];
        self::assertFalse(ResponseHeaderBudget::exceeds($headers));

        $headers['X-Wide'][0] .= 'v';
        self::assertTrue(ResponseHeaderBudget::exceeds($headers));
    }

    /**
     * Closes an injected response body and omits large headers from errors.
     */
    public function testInjectedResponseRejectsHeadersWithoutRetainingThem(): void
    {
        $body = Utils::streamFor('{}');
        $response = new HttpResponse(200, [
            'X-Request-Id' => 'req-bounded',
            'X-Correlation-Id' => str_repeat('C', 300),
            'X-Private-Diagnostic' => str_repeat('synthetic-header-canary', 4_000),
        ], $body);

        try {
            (new ResponseDecoder())->decode($response, ResponseDecoder::object(...));
            self::fail('The oversized response headers must be rejected before decoding.');
        } catch (ProtocolException $exception) {
            self::assertSame(200, $exception->metadata->httpStatus);
            self::assertSame('req-bounded', $exception->metadata->requestId);
            self::assertNull($exception->metadata->correlationId);
            self::assertCount(1, $exception->metadata->headers);
            self::assertFalse($body->isReadable());
            self::assertStringNotContainsString('synthetic-header-canary', print_r($exception, true));
        }
    }
}
