<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Api\Account\ReviewCreateRequest;
use IEXExchanger\Sdk\Api\Exchange\CreateOrderRequest;
use IEXExchanger\Sdk\Api\Exchange\PaymentInstructions;
use IEXExchanger\Sdk\Api\Exchange\QuoteRequest;
use IEXExchanger\Sdk\Api\Exchange\RouteSnapshot;
use IEXExchanger\Sdk\Api\Exception\ApiException;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Exception\TransportException;
use IEXExchanger\Sdk\Api\Partner\PartnerPayoutCreateRequest;
use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\ResponseMetadata;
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
 * Prevents credentials and customer data from leaking through common diagnostics.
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
     * Discards raw result, header, and metadata arguments after a typed response fails hydration.
     */
    public function testMalformedTypedResponseDoesNotExposePrivateDataInExceptionTrace(): void
    {
        $account = 'payment-account-trace-canary';
        $header = 'response-header-trace-canary';
        $filter = 'metadata-filter-trace-canary';
        $body = json_encode([
            'state' => 0,
            'message' => 'OK',
            'meta' => [
                'request_id' => 'trace-request',
                'correlation_id' => 'trace-correlation',
                'timestamp' => '2026-12-05T14:00:00+04:00',
                'filters' => ['account' => $filter],
            ],
            'result' => [
                'tracking_id' => 'order-example',
                'status' => 'awaiting_payment',
                'mode' => 'requisites',
                'details' => ['account' => $account, 'fields' => []],
                'amount' => 'invalid-decimal',
            ],
        ], JSON_THROW_ON_ERROR);

        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            try {
                (new ResponseDecoder())->decode(
                    new HttpResponse(200, ['X-Private-Diagnostic' => $header], $body),
                    PaymentInstructions::fromPayload(...),
                );
                self::fail('Malformed payment instructions must be rejected.');
            } catch (ProtocolException $exception) {
                self::assertStringContainsString('amount', $exception->getMessage());
                self::assertNull($exception->getPrevious());

                $trace = print_r($exception->getTrace(), true);
                self::assertStringNotContainsString($account, $trace);
                self::assertStringNotContainsString($header, $trace);
                self::assertStringNotContainsString($filter, $trace);
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Removes raw snapshot data from traces when a valid JSON exponent overflows a PHP float.
     */
    public function testUnrepresentableRouteSnapshotHasSanitizedDecoderAndDirectTraces(): void
    {
        $body = <<<'JSON'
{"state":0,"message":"OK","meta":{"request_id":"snapshot-request","correlation_id":"snapshot-correlation","timestamp":"2026-12-05T14:00:00+04:00"},"result":{"version":"route-snapshot-v1","route_id":7,"hash":"hash","expiry_signature":"signature","generated_at":"2026-12-05T14:00:00Z","expires_at":"2026-12-05T15:00:00Z","huge":1e999,"sibling":"snapshot-sibling-trace-canary"}}
JSON;
        $header = 'snapshot-header-trace-canary';
        $decoded = json_decode($body, false, 512, JSON_THROW_ON_ERROR);

        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            foreach ([
                static fn () => (new ResponseDecoder())->decode(
                    new HttpResponse(200, ['X-Private-Diagnostic' => $header], $body),
                    RouteSnapshot::fromPayload(...),
                ),
                static fn () => RouteSnapshot::fromPayload(
                    $decoded->result,
                    new ResponseMetadata(200, ['X-Private-Diagnostic' => [$header]]),
                ),
            ] as $decode) {
                try {
                    $decode();
                    self::fail('An unrepresentable snapshot must be rejected.');
                } catch (ProtocolException $exception) {
                    self::assertStringContainsString('route snapshot cannot be represented', $exception->getMessage());
                    self::assertNull($exception->getPrevious());
                    self::assertSame($header, $exception->metadata->header('X-Private-Diagnostic'));

                    $trace = print_r($exception->getTrace(), true).var_export($exception->getTrace(), true);
                    self::assertStringNotContainsString('snapshot-sibling-trace-canary', $trace);
                    self::assertStringNotContainsString($header, $trace);
                }
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Treats native JSON errors from any result decoder as sanitized protocol failures.
     */
    public function testResultJsonExceptionDoesNotRetainRawDecoderArguments(): void
    {
        $body = <<<'JSON'
{"state":0,"message":"OK","meta":{"request_id":"result-request","correlation_id":"result-correlation","timestamp":"2026-12-05T14:00:00+04:00"},"result":{"private":"decoder-result-trace-canary","huge":1e999}}
JSON;
        $header = 'decoder-header-trace-canary';

        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            try {
                (new ResponseDecoder())->decode(
                    new HttpResponse(200, ['X-Private-Diagnostic' => $header], $body),
                    static fn (mixed $result, ResponseMetadata $metadata): string => json_encode($result, JSON_THROW_ON_ERROR),
                );
                self::fail('A result decoder JSON error must be converted to a protocol error.');
            } catch (ProtocolException $exception) {
                self::assertSame('The API operation result could not be decoded.', $exception->getMessage());
                self::assertNull($exception->getPrevious());
                self::assertSame($header, $exception->metadata->header('X-Private-Diagnostic'));

                $trace = print_r($exception->getTrace(), true).var_export($exception->getTrace(), true);
                self::assertStringNotContainsString('decoder-result-trace-canary', $trace);
                self::assertStringNotContainsString($header, $trace);
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Keeps response headers, envelope fields, and arbitrary detail text out of routine protocol diagnostics.
     */
    public function testProtocolExceptionObjectDiagnosticsOmitResponseData(): void
    {
        $detail = 'synthetic-protocol-detail-canary';
        $header = 'synthetic-protocol-header-canary';
        $filter = 'synthetic-protocol-filter-canary';
        $metadata = new ResponseMetadata(
            httpStatus: 502,
            headers: ['X-Private-Diagnostic' => [$header]],
            filters: (object) ['customer' => $filter],
        );

        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            $exception = new ProtocolException($detail, $metadata);
            self::assertSame($detail, $exception->getMessage());
            self::assertSame($header, $exception->metadata->header('X-Private-Diagnostic'));

            ob_start();
            var_dump($exception);
            $debugDump = (string) ob_get_clean();

            foreach ([print_r($exception, true), $debugDump, json_encode($exception, JSON_THROW_ON_ERROR), print_r($exception->getTrace(), true)] as $diagnostic) {
                foreach ([$detail, $header, $filter] as $privateValue) {
                    self::assertStringNotContainsString($privateValue, $diagnostic);
                }
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Keeps response headers out of both structural and byte-limit rejection traces.
     */
    public function testResponseBudgetFailuresDoNotExposeHeadersInExceptionTraces(): void
    {
        $header = 'response-budget-header-canary';
        $previous = ini_set('zend.exception_ignore_args', '0');

        try {
            foreach ([
                new ResponseDecoder(maxResponseTokens: 1),
                new ResponseDecoder(maxResponseBytes: 1),
            ] as $decoder) {
                try {
                    $decoder->decode(new HttpResponse(200, ['X-Private-Diagnostic' => $header], '{}'), ResponseDecoder::object(...));
                    self::fail('The response must exceed the configured budget.');
                } catch (ProtocolException $exception) {
                    self::assertSame(200, $exception->metadata->httpStatus);
                    self::assertStringNotContainsString($header, print_r($exception->getTrace(), true));
                }
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Keeps durable write identifiers out of validation traces and ordinary debug output.
     */
    public function testIdempotencyKeyIsRedactedFromValidationTraceAndDebugOutput(): void
    {
        $validKey = 'durable-key-debug-canary';
        $invalidKey = 'durable-key-trace-canary!';
        $options = new RequestOptions(idempotencyKey: $validKey);

        self::assertSame($validKey, $options->idempotencyKey);
        self::assertStringNotContainsString($validKey, print_r($options, true));

        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            foreach ([
                static fn () => new RequestOptions(idempotencyKey: $invalidKey),
                static fn () => $options->withIdempotencyKey($invalidKey),
            ] as $createInvalidOptions) {
                try {
                    $createInvalidOptions();
                    self::fail('An invalid idempotency key must be rejected.');
                } catch (InvalidArgumentException $exception) {
                    self::assertStringNotContainsString($invalidKey, print_r($exception->getTrace(), true));
                }
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Keeps submitted review content private across validation, transport, and debug paths.
     */
    public function testReviewContentIsRedactedFromValidationTransportAndDebugOutput(): void
    {
        $name = 'review-name-trace-canary';
        $text = 'review-text-trace-canary';
        $review = new ReviewCreateRequest($name, $text, trackingId: 'order-example');

        self::assertSame($name, $review->name);
        self::assertSame($text, $review->text);
        self::assertStringNotContainsString($name, print_r($review, true));
        self::assertStringNotContainsString($text, print_r($review, true));

        $transport = new class () implements ClientInterface {
            /**
             * Simulates a failure after request assembly and signing.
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

        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            try {
                new ReviewCreateRequest($name, $text);
                self::fail('A review without an order reference must be rejected.');
            } catch (InvalidArgumentException $exception) {
                $trace = print_r($exception->getTrace(), true);
                self::assertStringNotContainsString($name, $trace);
                self::assertStringNotContainsString($text, $trace);
            }

            try {
                $client->account()->createReview($review);
                self::fail('The synthetic transport must fail.');
            } catch (TransportException $exception) {
                $trace = print_r($exception->getTrace(), true);
                self::assertStringNotContainsString($name, $trace);
                self::assertStringNotContainsString($text, $trace);
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Preserves exact server text through explicit accessors while keeping diagnostics response-independent.
     */
    public function testApiExceptionEscapesControlCharactersInDiagnostics(): void
    {
        $localizedMessage = "Ошибка\r\n\x1B[31mmessage";
        $errorCode = "invalid\r\n\x1B[31mcode";
        $exception = new ApiException($localizedMessage, $errorCode, null, new ResponseMetadata(400, []));

        self::assertSame($localizedMessage, $exception->localizedMessage());
        self::assertSame($errorCode, $exception->rawErrorCode());
        self::assertSame('The API rejected the request.', $exception->getMessage());

        foreach ([$exception->getMessage(), $exception->errorCode] as $diagnostic) {
            self::assertStringNotContainsString("\r", $diagnostic);
            self::assertStringNotContainsString("\n", $diagnostic);
            self::assertStringNotContainsString("\x1B", $diagnostic);
        }

        $trace = print_r($exception->getTrace(), true);
        self::assertStringNotContainsString($localizedMessage, $trace);
        self::assertStringNotContainsString($errorCode, $trace);
    }

    /**
     * Keeps reflected printable server values out of routine exception logging.
     */
    public function testApiExceptionDoesNotLogPrintableServerValues(): void
    {
        $message = 'Failure synthetic-bearer-token-canary';
        $code = 'synthetic-error-code-canary';
        $details = 'synthetic-error-details-canary';
        $header = 'synthetic-header-canary';
        $body = json_encode([
            'state' => 1,
            'message' => $message,
            'code' => 401,
            'error' => ['code' => $code, 'details' => ['reason' => $details]],
            'meta' => [
                'request_id' => 'trace-request',
                'correlation_id' => 'trace-correlation',
                'timestamp' => '2026-12-05T14:00:00+04:00',
            ],
        ], JSON_THROW_ON_ERROR);

        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            try {
                (new ResponseDecoder())->decode(
                    new HttpResponse(401, ['X-Private-Diagnostic' => $header], $body),
                    ResponseDecoder::object(...),
                );
                self::fail('The API rejection must throw an ApiException.');
            } catch (ApiException $exception) {
                self::assertSame('The API rejected the request.', $exception->getMessage());
                self::assertSame($message, $exception->localizedMessage());
                self::assertSame($code, $exception->errorCode);
                self::assertSame($code, $exception->rawErrorCode());

                ob_start();
                var_dump($exception);
                $debugDump = (string) ob_get_clean();

                foreach ([$exception->getMessage(), (string) $exception, print_r($exception, true), $debugDump, json_encode($exception, JSON_THROW_ON_ERROR)] as $diagnostic) {
                    foreach ([$message, $code, $details, $header] as $privateValue) {
                        self::assertStringNotContainsString($privateValue, $diagnostic);
                    }
                }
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
     * Preserves explicit webhook configuration access while redacting routine diagnostics.
     */
    public function testEndpointCannotBeExportedOrSerializedWithItsSecret(): void
    {
        $callbackUrl = 'https://receiver.example/webhook?token=synthetic-url-token-canary';
        $endpoint = new Endpoint(
            id: 'endpoint-example',
            name: 'Example',
            url: $callbackUrl,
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
        self::assertSame($callbackUrl, $endpoint->url);
        self::assertStringNotContainsString(self::WEBHOOK_SECRET, var_export($endpoint, true));

        ob_start();
        var_dump($endpoint);
        $debugDump = (string) ob_get_clean();
        foreach ([print_r($endpoint, true), $debugDump, json_encode($endpoint, JSON_THROW_ON_ERROR)] as $diagnostic) {
            self::assertStringNotContainsString('synthetic-url-token-canary', $diagnostic);
            self::assertStringNotContainsString(self::WEBHOOK_SECRET, $diagnostic);
        }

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
