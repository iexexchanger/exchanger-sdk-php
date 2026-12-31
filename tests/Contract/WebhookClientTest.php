<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Resources\Subscriptions;
use PHPUnit\Framework\TestCase;

/**
 * Checks the signed requests that manage webhook destinations through Guzzle.
 * The fixtures also distinguish the one-time provisioning response from the
 * endpoint data that may be shown to an operator later.
 */
final class WebhookClientTest extends TestCase
{
    /**
     * The response to a new subscription must expose the one-time signing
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

        $response = $service->subscribe(
            new Input\Subscription('Notifier', 'https://example.test/webhook', ['api.test']),
            new Options(idempotencyKey: 'create-webhook-fixture'),
        );

        self::assertInstanceOf(Model\WebhookEndpoint::class, $response->data);
        self::assertSame(['api.test'], $response->data->events);
        self::assertSame('Notifier', $response->data->name);
        self::assertSame('one-time-fixture-secret', $response->data->secret());
        self::assertFalse(property_exists($response->data->raw, 'secret'));
        self::assertStringNotContainsString('one-time-fixture-secret', var_export($response->data, true));
        self::assertStringNotContainsString('one-time-fixture-secret', print_r($response, true));
        self::assertStringNotContainsString('one-time-fixture-secret', var_export($response, true));
        self::assertStringContainsString('one-time-fixture-secret', $response->raw());
        self::assertStringNotContainsString('one-time-fixture-secret', json_encode($response, JSON_THROW_ON_ERROR));
        self::assertSame('v2', $response->data->payloadVersion);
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

        self::assertSame('api.test', $response->data->event->type);
        self::assertSame([], $response->data->deliveries);
        $request = $handler->getLastRequest();
        self::assertNotNull($request);
        self::assertSame('/api/v3/private/webhooks/test', $request->getUri()->getPath());
        self::assertSame('', (string) $request->getBody());
    }

    /**
     * Configures a single synthetic installation with the test's Guzzle handler.
     *
     * @param MockHandler $handler
     * @return Subscriptions
     */
    private function service(MockHandler $handler): Subscriptions
    {
        return new Exchanger(new Configuration(
            'https://exchanger.example',
            new Credentials('1|synthetic-token', 'synthetic-request-key'),
            http: new Client(['handler' => $handler]),
        ))->subscriptions;
    }

    /**
     * Verifies an incoming delivery through the common client without an API key.
     * A different secret or a modified body must invalidate the same captured event.
     */
    public function testClientProvidesAnOfflineVerifierBoundOnlyToTheDestination(): void
    {
        $contents = file_get_contents(__DIR__.'/../Fixtures/Webhooks/delivery-v2.json');
        self::assertIsString($contents);
        /** @var array{secret: string, headers: array<string, string>, body: string, now: int} $sample */
        $sample = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        $api = new Exchanger(new Configuration('https://example.test', http: new Client(['handler' => new MockHandler()])));
        $verifier = $api->notifications->verifier($sample['secret']);
        $event = $verifier->verify($sample['headers'], $sample['body'], $sample['now']);
        self::assertNotNull($event);
        self::assertSame($sample['headers']['X-Webhook-Event-Id'], $event->id);
        self::assertNull($verifier->verify($sample['headers'], $sample['body'].' ', $sample['now']));
        self::assertNull($api->notifications->verifier('unrelated')->verify($sample['headers'], $sample['body'], $sample['now']));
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
