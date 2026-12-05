<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Webhooks\CreateRequest;
use IEXExchanger\Sdk\Api\Webhooks\WebhooksClient;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Internal\Http\Executor;
use PHPUnit\Framework\TestCase;

/**
 * Exercises the typed webhook API at the PSR-18 boundary.
 */
final class WebhookClientTest extends TestCase
{
    /**
     * An encrypted server creation receipt must expose the one-time signing
     * secret to the caller and keep it out of model diagnostics.
     */
    public function testCreateReturnsItsSigningSecretWithTheSubscription(): void
    {
        $handler = new MockHandler([new Response(201, ['Idempotency-Replayed' => 'true'], $this->envelope([
            'endpoint' => [
                'id' => '173337f6-23d3-4f13-93bd-c1402b3bbdfb',
                'name' => 'Notifier',
                'url' => 'https://example.test/webhook',
                'events' => ['api.test'],
                'status' => 'active',
                'signing_algorithm' => 'hmac-sha256-v2',
                'payload_version' => 'v2',
                'secret' => 'one-time-fixture-secret',
            ],
        ]))]);
        $service = $this->service($handler);

        $response = $service->create(
            new CreateRequest('Notifier', 'https://example.test/webhook', ['api.test']),
            new RequestOptions(idempotencyKey: 'create-webhook-fixture'),
        );

        self::assertSame('one-time-fixture-secret', $response->result->endpoint->secret());
        self::assertArrayNotHasKey('secret', $response->result->endpoint->__debugInfo());
        self::assertSame('v2', $response->result->endpoint->payloadVersion);
        $request = $handler->getLastRequest();
        self::assertNotNull($request);
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/api/v3/private/webhooks', $request->getUri()->getPath());
        self::assertSame('create-webhook-fixture', $request->getHeaderLine('Idempotency-Key'));
        self::assertSame('v2', $request->getHeaderLine('X-Api-Signature-Version'));
    }

    /**
     * A test without matching subscriptions may succeed with an empty delivery list.
     */
    public function testCanQueueAnEventWithoutAnOptionalBody(): void
    {
        $handler = new MockHandler([new Response(201, [], $this->envelope([
            'event' => [
                'id' => '96da6cfd-7d0b-4c7d-a86c-845d24544baf',
                'type' => 'api.test',
                'status' => 'queued',
                'request_id' => 'test-request',
                'correlation_id' => 'test-correlation',
            ],
            'deliveries' => [],
        ]))]);
        $service = $this->service($handler);

        $response = $service->test();

        self::assertSame('api.test', $response->result->event->type);
        self::assertSame([], $response->result->deliveries);
        $request = $handler->getLastRequest();
        self::assertNotNull($request);
        self::assertSame('/api/v3/private/webhooks/test', $request->getUri()->getPath());
        self::assertSame('', (string) $request->getBody());
    }

    /**
     * Configures a single synthetic installation with the test's PSR-18 transport.
     *
     * @param MockHandler $handler
     * @return WebhooksClient
     */
    private function service(MockHandler $handler): WebhooksClient
    {
        return new WebhooksClient(new Executor(
            new Config('https://exchanger.example', new Credentials('1|synthetic-token', 'synthetic-request-key')),
            new Client(['handler' => $handler]),
            new HttpFactory(),
        ));
    }

    /**
     * Wraps the operation-specific fixture in a valid success envelope.
     *
     * @param array<string, mixed> $result
     * @return string
     */
    private function envelope(array $result): string
    {
        return json_encode([
            'state' => 0,
            'message' => 'OK',
            'meta' => [
                'request_id' => 'fixture-request',
                'correlation_id' => 'fixture-correlation',
                'timestamp' => '2026-11-21T18:40:41.539921Z',
            ],
            'result' => $result,
        ], JSON_THROW_ON_ERROR);
    }
}
