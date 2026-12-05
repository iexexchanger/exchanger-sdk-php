<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Api\Exchange\CreateOrderRequest;
use IEXExchanger\Sdk\Api\Exchange\QuoteRequest;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Exception\TransportException;
use IEXExchanger\Sdk\Api\Partner\PartnerPayoutCreateRequest;
use IEXExchanger\Sdk\Api\Upload;
use IEXExchanger\Sdk\Api\Webhooks\Endpoint;
use IEXExchanger\Sdk\Api\Webhooks\EndpointResult;
use IEXExchanger\Sdk\Api\Webhooks\Verifier;
use IEXExchanger\Sdk\Client;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Internal\Http\ResponseDecoder;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/**
 * Prevents reusable API and webhook secrets from leaking through object export.
 */
final class SecretRedactionTest extends TestCase
{
    private const string TOKEN = 'synthetic-export-token';

    private const string HMAC_SECRET = 'synthetic-export-hmac-secret';

    private const string WEBHOOK_SECRET = 'synthetic-export-webhook-secret';

    /**
     * Prevents malformed creation or rotation receipts from appearing in trace arguments.
     */
    public function testMalformedWebhookReceiptDoesNotExposeSecretInExceptionTrace(): void
    {
        $body = json_encode([
            'state' => 0,
            'message' => 'OK',
            'meta' => [
                'request_id' => 'trace-request',
                'correlation_id' => 'trace-correlation',
                'timestamp' => '2026-12-05T14:00:00+04:00',
            ],
            'result' => [
                'endpoint' => [
                    'id' => 'endpoint-example',
                    'name' => 'Example',
                    'url' => 'https://receiver.example/webhook',
                    'events' => ['api.test'],
                    'status' => 'active',
                    'signing_algorithm' => 'hmac-sha256-v2',
                    'payload_version' => 'v2',
                    'secret' => self::WEBHOOK_SECRET,
                    'failure_count' => 'malformed',
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            try {
                (new ResponseDecoder())->decode(new HttpResponse(201, [], $body), EndpointResult::fromPayload(...));
                self::fail('The malformed receipt must be rejected.');
            } catch (ProtocolException $exception) {
                self::assertStringContainsString('failure_count', $exception->getMessage());
                self::assertStringNotContainsString(self::WEBHOOK_SECRET, print_r($exception->getTrace(), true));
                self::assertStringNotContainsString(self::WEBHOOK_SECRET, var_export($exception->getTrace(), true));
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Redacts customer input, payout destinations, file bytes, and filters on pre-dispatch errors.
     */
    public function testSensitiveRequestInputsDoNotAppearInExceptionTraces(): void
    {
        $transport = new class () implements ClientInterface {
            /**
             * Must never run for requests rejected by the local budgets.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                throw new LogicException('The rejected request reached the transport.');
            }
        };
        $client = new Client(
            new Config(
                'https://example.test',
                new Credentials('1|synthetic-token', 'synthetic-hmac-secret'),
                maxUploadBytes: 1,
                maxRequestBodyBytes: 1,
            ),
            $transport,
            new HttpFactory(),
        );

        $cases = [
            ['customer-bank-canary', static fn () => $client->orders()->preflight(new CreateOrderRequest(
                new QuoteRequest('10', routeId: 1),
                fromRequisite: 'customer-bank-canary',
            ))],
            ['payout-wallet-canary', static fn () => $client->partner()->previewPayout(new PartnerPayoutCreateRequest(1, 'payout-wallet-canary'))],
            ['file-bytes-canary', static fn () => $client->orders()->attachReceipt(1, new Upload('receipt.pdf', 'file-bytes-canary'), 'fixture-key')],
            ['filter-value-canary', static fn () => $client->orders()->list(['bad key' => 'filter-value-canary'])],
        ];

        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            foreach ($cases as [$secret, $send]) {
                try {
                    $send();
                    self::fail('The invalid request must be rejected before dispatch.');
                } catch (InvalidArgumentException $exception) {
                    self::assertStringNotContainsString($secret, print_r($exception->getTrace(), true));
                }
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Keeps customer requisites out of a sanitized transport failure trace.
     */
    public function testTransportFailureDoesNotExposeOrderInputInTrace(): void
    {
        $transport = new class () implements ClientInterface {
            /**
             * Simulates a PSR-18 connection failure after request assembly.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                throw new class ('synthetic connection failure') extends RuntimeException implements ClientExceptionInterface {
                };
            }
        };
        $client = new Client(
            new Config('https://example.test', new Credentials('1|synthetic-token', 'synthetic-hmac-secret')),
            $transport,
            new HttpFactory(),
        );
        $input = new CreateOrderRequest(
            new QuoteRequest('10', routeId: 1),
            fromRequisite: 'transport-customer-bank-canary',
        );

        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            try {
                $client->orders()->preflight($input);
                self::fail('The synthetic transport must fail.');
            } catch (TransportException $exception) {
                self::assertStringNotContainsString('transport-customer-bank-canary', print_r($exception->getTrace(), true));
                self::assertStringNotContainsString('synthetic-hmac-secret', print_r($exception->getTrace(), true));
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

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
