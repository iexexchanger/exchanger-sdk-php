<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Exception\ApiException;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Upload;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use ReflectionMethod;

/**
 * Verifies that the complete operation registry reaches the intended wire contract.
 *
 * @phpstan-type Operation array{
 *     method: string, path: string, sample_path: string, path_parameters: array<string, string|int>,
 *     signed: bool, content_type: string|null, body_required: bool, requires_key: bool
 * }
 * @phpstan-type Binding array{service: string, method: string}
 */
final class OperationCoverageTest extends TestCase
{
    private const string TOKEN = '70|sdk-contract-test';

    private const string SECRET = 'sdk-contract-synthetic-secret';

    private const string KEY = 'sdk-operation-contract-01';

    /**
     * Checks that the pinned registry and public method bindings cover the same operations.
     */
    public function testOperationManifestIsCompleteAndVerified(): void
    {
        /** @var array<string, Operation> $operations */
        $operations = self::readFixture('operations.json');
        /** @var array<string, Binding> $bindings */
        $bindings = self::readFixture('coverage.json');
        /** @var array{operations_sha256: string, http_operations: int} $source */
        $source = self::readFixture('source.json');
        $registryHash = hash_file('sha256', __DIR__.'/../Fixtures/Contract/operations.json');
        self::assertSame($source['operations_sha256'], $registryHash);
        self::assertGreaterThan(0, $source['http_operations']);
        self::assertCount($source['http_operations'], $operations);
        self::assertCount($source['http_operations'], $bindings);
        self::assertEqualsCanonicalizing(array_keys($operations), array_keys($bindings));
    }

    /**
     * Supplies one case for each operation from the pinned OpenAPI registry.
     *
     * @return iterable<string, array{string, Operation, Binding}>
     */
    public static function operations(): iterable
    {
        /** @var array<string, Operation> $operations */
        $operations = self::readFixture('operations.json');
        /** @var array<string, Binding> $bindings */
        $bindings = self::readFixture('coverage.json');
        foreach ($operations as $operationId => $operation) {
            yield $operationId => [$operationId, $operation, $bindings[$operationId]];
        }
    }

    /**
     * Captures one public method's request and verifies it at the Guzzle handler boundary.
     *
     * @param string $operationId
     * @param Operation $operation
     * @param Binding $binding
     */
    #[DataProvider('operations')]
    public function testOperationSendsItsDeclaredHttpRequest(string $operationId, array $operation, array $binding): void
    {
        $probe = new HttpResponse(422, ['Content-Type' => 'application/json'], json_encode([
            'state' => 1,
            'code' => 422,
            'message' => 'Contract probe',
            'error' => ['code' => 'sdk_contract_probe', 'details' => null],
            'meta' => [
                'request_id' => 'req-1',
                'correlation_id' => 'corr-1',
                'timestamp' => '2026-12-05T19:00:00Z',
            ],
        ], JSON_THROW_ON_ERROR));
        $capture = new MockHandler([$probe]);
        $client = new Exchanger(new Configuration(
            origin: 'https://contract.example',
            credentials: new Credentials(self::TOKEN, self::SECRET),
            http: new Client(['handler' => $capture]),
        ));

        $service = $client->{$binding['service']};
        self::assertIsObject($service);
        $method = new ReflectionMethod($service, $binding['method']);
        try {
            $method->invokeArgs($service, $this->arguments($binding, $operation));
            self::fail($operationId.' did not propagate the contract probe response.');
        } catch (ApiException $exception) {
            self::assertSame('sdk_contract_probe', $exception->errorCode, $operationId);
        }

        $request = $capture->getLastRequest();
        self::assertNotNull($request, $operationId);
        $this->assertWireRequest($operationId, $operation, $request);
    }

    /**
     * Reads the versioned contract fixture as an operation or binding map.
     *
     * @param string $name
     * @return mixed
     */
    private static function readFixture(string $name): mixed
    {
        $fixture = file_get_contents(__DIR__.'/../Fixtures/Contract/'.$name);
        self::assertIsString($fixture);

        return json_decode($fixture, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Supplies path values and minimal synthetic input to the public service method.
     *
     * @param Binding $binding
     * @param Operation $operation
     * @return list<mixed>
     */
    private function arguments(array $binding, array $operation): array
    {
        $quote = new Input\Quote('10.00', Input\Route::id(101));
        $card = new Input\Card('4111111111111111', '70df4c90-2e0c-4f51-bf22-675fb00c6210');
        $arguments = array_values($operation['path_parameters']);
        $input = match ($binding['service'].'.'.$binding['method']) {
            'catalog.resolve', 'catalog.capabilities' => Input\Route::pair('XTS', 'USD'),
            'exchange.quote' => $quote,
            'exchange.simulate', 'exchange.preflight', 'exchange.submit' => new Input\NewOrder($quote),
            'orders.confirm' => 'paid',
            'verification.requirements' => 'fixture-order',
            'verification.submit' => new Input\Verification(card: $card),
            'verification.submitIdentity' => new Input\Identity(['name' => 'Synthetic']),
            'verification.submitCard' => new Input\Card('4111111111111111', '70df4c90-2e0c-4f51-bf22-675fb00c6210', currencyId: 101),
            'files.begin' => new Input\Intent('identity_verification'),
            'payments.attachReceipt', 'files.commit', 'files.attachField' => new Upload('fixture.txt', 'synthetic upload', 'text/plain'),
            'account.review' => new Input\Review('Example', 'Synthetic review', trackingId: 'fixture'),
            'payouts.preview', 'payouts.request' => new Input\Payout(101, 'TEST-WALLET', '2.50'),
            'subscriptions.subscribe' => new Input\Subscription('Fixture', 'https://receiver.example/hook', ['order.payment_received']),
            'subscriptions.update' => new Input\ChangeSubscription(name: 'Revised'),
            default => null,
        };
        if ($input !== null) {
            $arguments[] = $input;
        }
        if ($operation['requires_key']) {
            $arguments[] = self::KEY;
        }

        return $arguments;
    }

    /**
     * Checks the final HTTP request and recomputes the canonical HMAC independently.
     *
     * @param string $id
     * @param Operation $operation
     * @param RequestInterface $request
     */
    private function assertWireRequest(string $id, array $operation, RequestInterface $request): void
    {
        self::assertSame($operation['method'], $request->getMethod(), $id);
        self::assertSame('/api/v3'.$operation['sample_path'], $request->getUri()->getPath(), $id);
        self::assertSame('application/json', $request->getHeaderLine('Accept'), $id);
        $body = (string) $request->getBody();
        $key = $request->getHeaderLine('Idempotency-Key');
        if ($operation['requires_key']) {
            self::assertSame(self::KEY, $key, $id);
        }

        $contentType = $request->getHeaderLine('Content-Type');
        $signedBytes = $body;
        if ($operation['content_type'] === 'multipart/form-data') {
            self::assertStringStartsWith('multipart/form-data; boundary=', $contentType, $id);
            self::assertStringContainsString('name="file"; filename="fixture.txt"', $body, $id);
            if (preg_match('/\r\n\r\n(.*?)\r\n--/s', $body, $match) !== 1) {
                self::fail($id.' does not contain a complete multipart body.');
            }
            $signedBytes = $match[1];
        } elseif ($operation['content_type'] === 'application/json' && ($operation['body_required'] || $body !== '')) {
            self::assertStringStartsWith('application/json', $contentType, $id);
            self::assertJson($body, $id);
        } elseif ($operation['content_type'] === null) {
            self::assertSame('', $body, $id);
        }

        if (!$operation['signed']) {
            self::assertFalse($request->hasHeader('Authorization'), $id);
            self::assertFalse($request->hasHeader('X-Api-Signature'), $id);

            return;
        }
        self::assertSame('Bearer '.self::TOKEN, $request->getHeaderLine('Authorization'), $id);
        self::assertSame('v2', $request->getHeaderLine('X-Api-Signature-Version'), $id);
        $canonical = implode("\n", [
            'v2',
            $request->getMethod(),
            $request->getUri()->getPath(),
            $request->getUri()->getQuery(),
            hash('sha256', $signedBytes),
            $request->getHeaderLine('X-Api-Timestamp'),
            $request->getHeaderLine('X-Api-Nonce'),
            $key,
        ]);
        self::assertSame('sha256='.hash_hmac('sha256', $canonical, self::SECRET), $request->getHeaderLine('X-Api-Signature'), $id);
    }
}
