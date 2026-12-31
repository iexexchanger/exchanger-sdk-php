<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Webhooks\Verifier;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * Checks the PHP receiver against raw v2 bytes signed by the API server.
 * The original encoding is part of the delivery signature.
 */
final class WebhookVerifierTest extends TestCase
{
    /**
     * Confirms that the shared server signature vector produces the expected typed event.
     */
    public function testVerifiesServerDelivery(): void
    {
        $fixture = $this->fixture();
        $verifier = new Verifier($fixture['secret']);

        $event = $verifier->verify($fixture['headers'], $fixture['body'], $fixture['now']);

        self::assertNotNull($event);
        self::assertSame($fixture['headers']['X-Webhook-Event-Id'], $event->id);
        self::assertSame('order.status_changed', $event->type);
        self::assertSame('v2', $event->payloadVersion);
        self::assertSame('01a1ff69-1d03-7c35-aa9e-784a66d64f88', $event->data->resource->id);
        self::assertSame(2, $event->data->fromStatus);
        self::assertSame(3, $event->data->toStatus);
    }

    /**
     * Rejects changed raw bytes, invalid timestamp windows, and repeated signed headers.
     */
    public function testRejectsUntrustedDeliveries(): void
    {
        $fixture = $this->fixture();
        $verifier = new Verifier($fixture['secret']);

        self::assertNull($verifier->verify($fixture['headers'], $fixture['body']."\n", $fixture['now']));
        self::assertNull($verifier->verify($fixture['headers'], $fixture['body'], $fixture['now'] + 301));
        self::assertNull($verifier->verify($fixture['headers'], $fixture['body'], $fixture['now'] - 301));

        $duplicate = $fixture['headers'];
        $duplicate['x-webhook-nonce'] = $duplicate['X-Webhook-Nonce'];
        self::assertNull($verifier->verify($duplicate, $fixture['body'], $fixture['now']));

        $wrongSecret = new Verifier('wrong-synthetic-key');
        self::assertNull($wrongSecret->verify($fixture['headers'], $fixture['body'], $fixture['now']));
    }

    /**
     * Numeric header names can be emitted as integer array keys by HTTP header bags.
     */
    public function testIgnoresNumericHeaderNames(): void
    {
        $fixture = $this->fixture();
        $headers = $fixture['headers'];
        $headers[123] = 'unrelated';

        $event = (new Verifier($fixture['secret']))->verify($headers, $fixture['body'], $fixture['now']);

        self::assertNotNull($event);
    }

    /**
     * Rejects a validly signed oversized body before hashing or decoding it.
     */
    public function testEnforcesConfigurableBodyLimit(): void
    {
        $fixture = $this->fixture();
        $body = $fixture['body'].str_repeat(' ', Verifier::DEFAULT_MAX_BODY_BYTES - strlen($fixture['body']) + 1);
        $headers = $this->signedHeadersForBody($fixture, $body);

        self::assertNull((new Verifier($fixture['secret']))->verify($headers, $body, $fixture['now']));
        self::assertNotNull((new Verifier($fixture['secret'], maxBodyBytes: strlen($body)))->verify($headers, $body, $fixture['now']));
    }

    /**
     * A nonpositive body limit cannot express a safe bound.
     */
    public function testRejectsNonpositiveBodyLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Verifier('synthetic-secret', maxBodyBytes: 0);
    }

    /**
     * Applies the count limit before traversing an unauthenticated header bag.
     */
    public function testBoundsHeaderNamesAndRepeatedValues(): void
    {
        $fixture = $this->fixture();
        $verifier = new Verifier($fixture['secret']);
        $headers = $fixture['headers'];
        for ($index = count($headers); $index < Verifier::DEFAULT_MAX_HEADER_FIELDS; $index++) {
            $headers['X-Padding-'.$index] = 'value';
        }

        self::assertNotNull($verifier->verify($headers, $fixture['body'], $fixture['now']));
        $headers['X-Padding-Overflow'] = 'value';
        self::assertNull($verifier->verify($headers, $fixture['body'], $fixture['now']));

        $headers = $fixture['headers'];
        $headers['X-Repeated'] = array_fill(0, Verifier::DEFAULT_MAX_HEADER_FIELDS - count($headers), 'value');
        self::assertNotNull($verifier->verify($headers, $fixture['body'], $fixture['now']));
        $headers['X-Repeated'][] = 'value';
        self::assertNull($verifier->verify($headers, $fixture['body'], $fixture['now']));
    }

    /**
     * Rejects oversized individual names and values before copying them.
     */
    public function testBoundsIndividualHeaderNamesAndValues(): void
    {
        $fixture = $this->fixture();
        $verifier = new Verifier($fixture['secret']);
        $headers = $fixture['headers'];
        $headers['X'.str_repeat('a', 255)] = 'value';
        self::assertNotNull($verifier->verify($headers, $fixture['body'], $fixture['now']));

        unset($headers['X'.str_repeat('a', 255)]);
        $headers['X'.str_repeat('a', 256)] = 'value';
        self::assertNull($verifier->verify($headers, $fixture['body'], $fixture['now']));

        $headers = $fixture['headers'];
        $headers['X-Padding'] = str_repeat('v', 8_192);
        self::assertNotNull($verifier->verify($headers, $fixture['body'], $fixture['now']));
        $headers['X-Padding'] .= 'v';
        self::assertNull($verifier->verify($headers, $fixture['body'], $fixture['now']));
    }

    /**
     * Includes unrelated fields in the exact aggregate header-byte budget.
     */
    public function testBoundsAggregateHeaderBytes(): void
    {
        $fixture = $this->fixture();
        $minimumBytes = $this->headerBytes($fixture['headers']);
        $verifier = new Verifier($fixture['secret'], maxHeaderBytes: $minimumBytes);

        self::assertNotNull($verifier->verify($fixture['headers'], $fixture['body'], $fixture['now']));
        self::assertNull((new Verifier($fixture['secret'], maxHeaderBytes: $minimumBytes - 1))
            ->verify($fixture['headers'], $fixture['body'], $fixture['now']));
    }

    /**
     * Limits the event type before regex and canonical HMAC construction.
     */
    public function testBoundsSignedEventTypeAtTheExactBoundary(): void
    {
        $fixture = $this->fixture();
        $acceptedType = str_repeat('x', Verifier::DEFAULT_MAX_EVENT_TYPE_BYTES);
        $accepted = $this->fixtureWithEventType($fixture, $acceptedType);
        self::assertNotNull((new Verifier($fixture['secret']))
            ->verify($accepted['headers'], $accepted['body'], $fixture['now']));

        $rejectedType = $acceptedType.'x';
        $rejected = $this->fixtureWithEventType($fixture, $rejectedType);
        self::assertNull((new Verifier($fixture['secret']))
            ->verify($rejected['headers'], $rejected['body'], $fixture['now']));
        self::assertNotNull((new Verifier($fixture['secret'], maxEventTypeBytes: strlen($rejectedType)))
            ->verify($rejected['headers'], $rejected['body'], $fixture['now']));
    }

    /**
     * Rejects a forged header flood without scanning its long event type.
     */
    public function testRejectsForgedHeaderFlood(): void
    {
        $fixture = $this->fixture();
        $headers = $fixture['headers'];
        for ($index = 0; $index < 1_000; $index++) {
            $headers['X-Unrelated-'.$index] = str_repeat('v', 32);
        }
        $headers['X-Webhook-Event-Type'] = str_repeat('a', 100_000);
        $headers['X-Webhook-Signature'] = 'sha256='.str_repeat('0', 64);

        self::assertNull((new Verifier($fixture['secret']))
            ->verify($headers, $fixture['body'], $fixture['now']));
    }

    /**
     * Rejects malformed limit settings before accepting webhook traffic.
     */
    public function testRejectsNonpositiveHeaderLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Verifier('synthetic-secret', maxHeaderFields: 0);
    }

    /**
     * Accepts mathematical integers in decimal and exponent JSON notation.
     */
    public function testAcceptsExactlyIntegralStatusNumbers(): void
    {
        $fixture = $this->fixture();
        $verifier = new Verifier($fixture['secret']);

        foreach (['2.0' => 2, '2e0' => 2, '2e1' => 20, '9.007199254740991e15' => 9_007_199_254_740_991] as $token => $expected) {
            $body = $this->bodyWithFromStatus($fixture['body'], $token);
            $headers = $this->signedHeadersForBody($fixture, $body);
            $event = $verifier->verify($headers, $body, $fixture['now']);

            self::assertNotNull($event, 'Expected an integral status for '.$token);
            self::assertSame($expected, $event->data->fromStatus);
        }
    }

    /**
     * Numeric text inside an escaped JSON string must remain string content.
     */
    public function testPreservesEscapedStringsWhileReadingNumberTokens(): void
    {
        $fixture = $this->fixture();
        $requestId = 'quoted "9007199254740990.5"';
        $encodedRequestId = json_encode($requestId, JSON_THROW_ON_ERROR);
        $body = str_replace('"request_id":"quickstart-order-payment"', '"request_id":'.$encodedRequestId, $fixture['body']);
        self::assertNotSame($fixture['body'], $body);

        $headers = $this->signedHeadersForBody($fixture, $body);
        $event = (new Verifier($fixture['secret']))->verify($headers, $body, $fixture['now']);

        self::assertNotNull($event);
        self::assertSame($requestId, $event->requestId);
    }

    /**
     * PHP's floating point conversion must not round a fractional status into an integer.
     */
    public function testRejectsFractionalStatusNearSafeIntegerBoundary(): void
    {
        $fixture = $this->fixture();
        $verifier = new Verifier($fixture['secret']);

        foreach (['9007199254740990.5', '9007199254740992', '2.0000001', '2e-1', '"2"'] as $token) {
            $body = $this->bodyWithFromStatus($fixture['body'], $token);
            $headers = $this->signedHeadersForBody($fixture, $body);

            self::assertNull($verifier->verify($headers, $body, $fixture['now']), 'Expected rejection for '.$token);
        }
    }

    /**
     * Changes one status token without decoding and re-encoding the signed JSON bytes.
     *
     * @param string $body
     * @param string $token
     * @return string
     */
    private function bodyWithFromStatus(string $body, string $token): string
    {
        $modified = str_replace('"from_status":2', '"from_status":'.$token, $body);
        self::assertNotSame($body, $modified);

        return $modified;
    }

    /**
     * Re-sign each variant to exercise the v2 schema after authentication.
     * Only the outer envelope may grow new fields. A repeated status can
     * otherwise change the transition when different parsers read the body.
     *
     * @param string $original Fragment from the server fixture.
     * @param string $replacement Alternate representation or schema violation.
     * @param bool $accepted Whether a receiver may process this notification.
     * @return void
     */
    #[TestWith(['2026-11-21', '2026-02-30', false])]
    #[TestWith(['2026-11-21T18:45:00.000000Z', '2024-02-29T00:00:00+04:00', true])]
    #[TestWith(['18:45:00.000000Z', '18:45:00+24:00', false])]
    #[TestWith(['"resource":', '"other":true,"resource":', false])]
    #[TestWith(['"type":"order"', '"type":"order","private":"x"', false])]
    #[TestWith(['"from_status":2', '"from_status":2,"from_\u0073tatus":4', false])]
    #[TestWith(['"data":', '"extension":{"key":"a:b"},"data":', true])]
    public function testAuthenticatedPayload(string $original, string $replacement, bool $accepted): void
    {
        $fixture = $this->fixture();
        $body = str_replace($original, $replacement, $fixture['body']);
        self::assertNotSame($fixture['body'], $body);
        $headers = $this->signedHeadersForBody($fixture, $body);
        $event = (new Verifier($fixture['secret']))->verify($headers, $body, $fixture['now']);

        self::assertSame($accepted, $event !== null);
    }

    /**
     * Verify the decimal headers before casting. A leading zero changes
     * the signed representation and an oversized attempt loses precision
     * in receivers that share the interoperable JSON integer range.
     *
     * @param string $field Signed decimal header to change.
     * @param string $value Replacement including its original spelling.
     * @return void
     */
    #[TestWith(['X-Webhook-Timestamp', '0'])]
    #[TestWith(['X-Webhook-Attempt', '9007199254740992'])]
    public function testRejectsAmbiguousDecimalHeaders(string $field, string $value): void
    {
        $fixture = $this->fixture();
        $fixture['headers'][$field] = $value.$fixture['headers'][$field];
        $headers = $this->signedHeadersForBody($fixture, $fixture['body']);

        self::assertNull((new Verifier($fixture['secret']))->verify($headers, $fixture['body'], $fixture['now']));
    }

    /**
     * Signs altered body bytes independently of the verifier implementation.
     *
     * @param array{headers:array<string,string>, body:string, now:int, secret:string} $fixture
     * @param string $body
     * @return array<string,string>
     */
    private function signedHeadersForBody(array $fixture, string $body): array
    {
        $headers = $fixture['headers'];
        $canonical = implode("\n", [
            'webhook-v2',
            $headers['X-Webhook-Event-Id'],
            $headers['X-Webhook-Event-Type'],
            $headers['X-Webhook-Timestamp'],
            $headers['X-Webhook-Attempt'],
            $headers['X-Webhook-Nonce'],
            hash('sha256', $body),
        ]);
        $headers['X-Webhook-Signature'] = 'sha256='.hash_hmac('sha256', $canonical, $fixture['secret']);

        return $headers;
    }

    /**
     * Replaces the signed event type in both the body and canonical headers.
     *
     * @param array{headers:array<string,string>, body:string, now:int, secret:string} $fixture
     * @param string $type
     * @return array{headers:array<string,string>, body:string}
     */
    private function fixtureWithEventType(array $fixture, string $type): array
    {
        $body = str_replace('"type":"order.status_changed"', '"type":"'.$type.'"', $fixture['body']);
        self::assertNotSame($fixture['body'], $body);
        $fixture['headers']['X-Webhook-Event-Type'] = $type;

        return ['headers' => $this->signedHeadersForBody($fixture, $body), 'body' => $body];
    }

    /**
     * Measures header bytes the same way the verifier budgets HTTP fields.
     *
     * @param array<string,string> $headers
     * @return int
     */
    private function headerBytes(array $headers): int
    {
        $bytes = 0;
        foreach ($headers as $name => $value) {
            $bytes += strlen($name) + strlen($value) + 4;
        }

        return $bytes;
    }

    /**
     * Reads the immutable signature vector shared with the Go contract test.
     *
     * @return array{headers:array<string,string>, body:string, now:int, secret:string}
     */
    private function fixture(): array
    {
        $json = file_get_contents(__DIR__.'/../Fixtures/Webhooks/delivery-v2.json');
        self::assertIsString($json);

        /** @var array{headers:array<string,string>, body:string, now:int, secret:string} $fixture */
        $fixture = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return $fixture;
    }
}
