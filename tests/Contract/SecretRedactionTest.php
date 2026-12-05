<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Api\Webhooks\Endpoint;
use IEXExchanger\Sdk\Api\Webhooks\Verifier;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * Prevents reusable API and webhook secrets from leaking through object export.
 */
final class SecretRedactionTest extends TestCase
{
    private const string TOKEN = 'synthetic-export-token';

    private const string HMAC_SECRET = 'synthetic-export-hmac-secret';

    private const string WEBHOOK_SECRET = 'synthetic-export-webhook-secret';

    /**
     * Keeps explicit credential access functional while hiding nested secrets.
     */
    public function testCredentialsCannotBeExportedOrSerializedWithSecrets(): void
    {
        $credentials = new Credentials(self::TOKEN, self::HMAC_SECRET);
        $config = new Config('https://exchange.example', $credentials);

        self::assertSame(self::TOKEN, $credentials->bearerToken());
        self::assertSame(self::HMAC_SECRET, $credentials->hmacSecret());
        self::assertStringNotContainsString(self::TOKEN, var_export($config, true));
        self::assertStringNotContainsString(self::HMAC_SECRET, var_export($config, true));
        $this->assertSerializationIsRejected($config);
    }

    /**
     * Redacts the secret held by an independently constructed verifier.
     */
    public function testWebhookVerifierCannotBeExportedOrSerializedWithItsSecret(): void
    {
        $verifier = new Verifier(self::WEBHOOK_SECRET);

        self::assertStringNotContainsString(self::WEBHOOK_SECRET, var_export($verifier, true));
        $this->assertSerializationIsRejected($verifier);
    }

    /**
     * Preserves access to a one-time subscription secret without exporting it.
     */
    public function testEndpointCannotBeExportedOrSerializedWithItsSecret(): void
    {
        $endpoint = new Endpoint(
            id: 'endpoint-example',
            name: 'Example',
            url: 'https://receiver.example/webhook',
            events: ['order.updated'],
            status: 'active',
            signingAlgorithm: 'hmac-sha256',
            payloadVersion: 'v2',
            secretFingerprint: null,
            secret: self::WEBHOOK_SECRET,
            failureCount: null,
            lastDeliveryAt: null,
            lastSuccessAt: null,
            lastFailureAt: null,
            createdAt: null,
            updatedAt: null,
        );

        self::assertSame(self::WEBHOOK_SECRET, $endpoint->secret());
        self::assertStringNotContainsString(self::WEBHOOK_SECRET, var_export($endpoint, true));
        $this->assertSerializationIsRejected($endpoint);
    }

    /**
     * Ensures serialization fails instead of creating a reusable credential copy.
     *
     * @param object $value
     * @return void
     */
    private function assertSerializationIsRejected(object $value): void
    {
        try {
            serialize($value);
            self::fail('An object containing a secret must reject serialization.');
        } catch (LogicException $exception) {
            self::assertSame('Secrets cannot be serialized.', $exception->getMessage());
        }
    }
}
