<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Api\Account\ReviewCreateRequest;
use IEXExchanger\Sdk\Api\Exception\ApiException;
use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Upload;
use IEXExchanger\Sdk\Client;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use stdClass;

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
        /** @var array{operations_sha256: string} $source */
        $source = self::readFixture('source.json');
        $registryHash = hash_file('sha256', __DIR__.'/../Fixtures/Contract/operations.json');
        self::assertSame($source['operations_sha256'], $registryHash);
        self::assertCount(79, $operations);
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
     * Captures one public method's request and verifies it at the PSR-18 boundary.
     *
     * @param string $operationId
     * @param Operation $operation
     * @param Binding $binding
     */
    #[DataProvider('operations')]
    public function testOperationSendsItsDeclaredHttpRequest(string $operationId, array $operation, array $binding): void
    {
        $capture = new class () implements ClientInterface {
            public ?RequestInterface $request = null;

            /**
             * Records the final request and returns a predictable v3 error envelope.
             *
             * @param RequestInterface $request
             * @return ResponseInterface
             */
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->request = $request;

                return new HttpResponse(422, ['Content-Type' => 'application/json'], '{"state":1,"code":422,"message":"Contract probe","error":{"code":"sdk_contract_probe"},"meta":{"request_id":"req-1","correlation_id":"corr-1","timestamp":"2026-12-05T19:00:00Z"}}');
            }
        };
        $client = new Client(new Config(
            origin: 'https://contract.example',
            credentials: new Credentials(bearerToken: self::TOKEN, hmacSecret: self::SECRET),
        ), $capture, new HttpFactory());

        $serviceGetter = new ReflectionMethod($client, $binding['service']);
        $service = $serviceGetter->invoke($client);
        self::assertIsObject($service);
        $method = new ReflectionMethod($service, $binding['method']);
        try {
            $method->invokeArgs($service, $this->arguments($method, $operation));
            self::fail($operationId.' did not propagate the contract probe response.');
        } catch (ApiException $exception) {
            self::assertSame('sdk_contract_probe', $exception->errorCode, $operationId);
        }

        self::assertInstanceOf(RequestInterface::class, $capture->request, $operationId);
        $this->assertWireRequest($operationId, $operation, $capture->request);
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
     * @param ReflectionMethod $method
     * @param Operation $operation
     * @return list<mixed>
     */
    private function arguments(ReflectionMethod $method, array $operation): array
    {
        preg_match_all('/\{([^}]+)\}/', $operation['path'], $placeholders);
        $arguments = [];
        foreach ($method->getParameters() as $index => $parameter) {
            if (isset($placeholders[1][$index])) {
                $arguments[] = $operation['path_parameters'][$placeholders[1][$index]];
                continue;
            }
            if ($parameter->isOptional()) {
                break;
            }
            $arguments[] = $this->argumentValue($parameter);
        }

        return $arguments;
    }

    /**
     * Supplies one minimal synthetic input value of the declared argument type.
     *
     * @param ReflectionParameter $parameter
     * @return mixed
     */
    private function argumentValue(ReflectionParameter $parameter): mixed
    {
        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }
        $name = strtolower($parameter->getName());
        $type = $parameter->getType();
        if (!$type instanceof ReflectionNamedType) {
            return $type?->allowsNull() ? null : '{}';
        }

        return match ($type->getName()) {
            ReviewCreateRequest::class => new ReviewCreateRequest(name: 'Fixture', text: 'Synthetic review', trackingId: 'sdk-fixture'),
            Upload::class => new Upload('fixture.txt', 'synthetic upload', 'text/plain'),
            RequestOptions::class => new RequestOptions(),
            stdClass::class, 'object' => new stdClass(),
            'int' => 101,
            'float' => 10.0,
            'bool' => true,
            'array' => [],
            'string' => match (true) {
                str_contains($name, 'key') => self::KEY,
                str_contains($name, 'amount') => '10',
                $name === 'type' => 'paid',
                str_contains($name, 'url') => 'https://receiver.example/hook',
                str_contains($name, 'purpose') => 'identity_verification',
                str_contains($name, 'tracking') => 'sdk-fixture',
                default => 'synthetic input',
            },
            default => $this->makeFixtureObject($type->getName()),
        };
    }

    /**
     * Builds a synthetic DTO from its constructor parameters.
     *
     * @param string $className
     * @return object
     */
    private function makeFixtureObject(string $className): object
    {
        self::assertTrue(class_exists($className));
        $class = new ReflectionClass($className);
        $parameters = $class->getConstructor()?->getParameters() ?? [];

        return $class->newInstanceArgs(array_map($this->argumentValue(...), $parameters));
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
