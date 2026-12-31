<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Psr7\Utils;
use GuzzleHttp\Psr7\Response;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Envelope;
use IEXExchanger\Sdk\Internal\HeaderBlock;
use IEXExchanger\Sdk\Internal\Json;
use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Target;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Upload;
use IEXExchanger\Sdk\Webhooks\Verifier;
use JsonSerializable;
use LogicException;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Exercises protocol limits at both accepted and rejected boundaries. These
 * checks run independently of the domain-specific request validators.
 */
final class ProtocolBoundsTest extends TestCase
{
    /**
     * Checks path segment encoding before substitution and prevents path navigation.
     * The byte limit applies independently to the original and escaped value.
     */
    public function testPathBoundaries(): void
    {
        $encoded = str_repeat(' ', 2_730).'aa';
        foreach ([$encoded, str_repeat('a', 4_096), "a/b%?\0é~", '%2e%2e'] as $segment) {
            self::assertSame('/api/v3/private/exchange/orders/'.rawurlencode($segment), Target::path(Operation::OrdersFind, ['order' => $segment]));
        }
        foreach (['', '.', '..', $encoded.'a', str_repeat('a', 4_097)] as $invalid) {
            self::reject(static fn () => Target::path(Operation::OrdersFind, ['order' => $invalid]));
        }
        self::reject(static fn () => Target::path(Operation::OrdersFind, []));
        self::reject(static fn () => Target::path(Operation::OrdersFind, ['other' => 'x']));
    }

    /**
     * Binds work even if every parameter is omitted. Long intermediate prefixes
     * cannot be repeated across nested branches without consuming a budget.
     */
    public function testQueryBoundaries(): void
    {
        self::assertSame(1_024, substr_count(Target::query(['filter' => range(0, 1_023)]), '='));
        self::assertSame(65_536, strlen(Target::query(['q' => str_repeat('a', 65_534)])));
        self::assertSame('', Target::query(array_fill(0, 65_536, null)));
        $longName = str_repeat('x', 60_000);
        self::assertSame('', Target::query([$longName => array_fill(0, 65_535, [])]));
        self::reject(static fn () => Target::query(['filter' => range(0, 1_024)]));
        self::reject(static fn () => Target::query(['q' => str_repeat(' ', 21_845)]));
        self::reject(static fn () => Target::query(array_fill(0, 65_537, null)));
        self::reject(static fn () => Target::query(['filter' => array_fill(0, 65_536, [])]));
        self::reject(static fn () => Target::query(['first' => array_fill(0, 65_535, null), 'second' => true]));
        self::reject(static fn () => Target::query([$longName => array_fill(0, 80, ['omitted' => null])]));
    }

    /**
     * Compares the preflight budget with actual JSON byte counts for Unicode,
     * escaped object keys, control characters and nested empty maps.
     */
    public function testExactJsonBudget(): void
    {
        $atLimit = ['x' => str_repeat('é', intdiv(Configuration::DEFAULT_MAX_REQUEST_BODY_BYTES - 8, 2))];
        self::assertSame(Configuration::DEFAULT_MAX_REQUEST_BODY_BYTES, strlen(Json::encode($atLimit)));
        $input = ['"\\'."\u{2028}\u{2029}" => ["\x08\t\n\f\r", (object) [], [1.0], (object) [0 => 'a', 1 => null]]];
        $json = json_encode($input, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        self::assertSame($json, Json::encode($input, strlen($json)));
        self::reject(static fn () => Json::encode($input, strlen($json) - 1));
        self::reject(static fn () => Json::encode(['data' => str_repeat("\0", 200_000)]));
        self::reject(static fn () => Json::encode(array_fill(0, 50_000, null)));
        self::reject(static fn () => Json::encode(['invalid' => "\xFF"]));
        self::reject(static fn () => Json::validateObject($json, strlen($json) - 1));
        self::reject(static fn () => Json::validateObject('{"incomplete":', 64));
    }

    /**
     * Ensures the size validator rejects custom serialization without executing
     * arbitrary callbacks or allocating their expansion.
     */
    public function testCustomSerializerIsNeverInvoked(): void
    {
        $serializer = new class () implements JsonSerializable {
            public bool $called = false;

            /**
             * Marks the side effect that must never happen during preflight.
             */
            public function jsonSerialize(): string
            {
                $this->called = true;

                return 'unexpected';
            }
        };
        self::reject(static fn () => Json::encode(['nested' => $serializer]));
        self::assertFalse($serializer->called);
    }

    /**
     * Applies independent transport and structure limits after rewinding the
     * response. Quoted punctuation must not consume JSON structure tokens.
     */
    public function testResponseLimitsAndRewind(): void
    {
        $quoted = '{[],: "quoted" \\ escaped';
        $body = json_encode([
            'state' => 0,
            'message' => $quoted,
            'result' => [],
            'meta' => ['request_id' => 'r', 'correlation_id' => 'c', 'timestamp' => '2026-12-31T07:30:00Z'],
        ], JSON_THROW_ON_ERROR);
        $decode = static fn (array|stdClass $value): array|stdClass => $value;
        foreach ([[strlen($body), 18], [strlen($body) - 1, 18], [strlen($body), 17]] as [$bytes, $tokens]) {
            $stream = Utils::streamFor($body);
            $stream->seek(0, SEEK_END);
            $response = new Response(200, ['X-Request-Id' => 'trace'], $stream);
            $reader = new Envelope(new Configuration('https://example.test', maxResponseBytes: $bytes, maxResponseTokens: $tokens));
            try {
                $result = $reader->receive($response, $decode);
                self::assertSame([strlen($body), 18], [$bytes, $tokens]);
                self::assertSame($quoted, $result->message);
                self::assertSame([], $result->data);
            } catch (ProtocolException $error) {
                self::assertNotSame([strlen($body), 18], [$bytes, $tokens]);
                self::assertSame('trace', $error->meta?->requestId);
            }
            self::assertFalse($stream->isReadable());
        }
    }

    /**
     * Counts repeated fields and framing bytes separately from payload bytes.
     * Failures retain only short trace identifiers and omit other headers.
     */
    public function testHeaderLimits(): void
    {
        $headers = ['X-Repeated' => array_fill(0, 256, 'value')];
        self::assertSame('value', (new HeaderBlock(512, 200))->read($headers)->header('X-Repeated'));
        $overhead = strlen('X-Wide') + 4;
        $wide = ['X-Wide' => [str_repeat('v', 65_536 - $overhead)]];
        self::assertSame(200, (new HeaderBlock(512, 200))->read($wide)->httpStatus);
        foreach ([$headers, $wide] as $accepted) {
            try {
                (new HeaderBlock(512, 200))->read($accepted + ['X-Extra' => ['one']]);
                self::fail('Oversized header set was accepted.');
            } catch (ProtocolException $error) {
                self::assertSame([], $error->meta?->headers);
            }
        }
    }

    /**
     * Exercises debug serializers separately from explicit secret use. Native
     * exports and object serialization must also protect signing credentials.
     */
    public function testPrivateDiagnostics(): void
    {
        foreach ([new Credentials('1|private-canary', 'secret-canary'), new Verifier('endpoint-canary')] as $holder) {
            self::assertStringNotContainsString('canary', var_export($holder, true).print_r($holder, true).json_encode($holder, JSON_THROW_ON_ERROR));
            try {
                serialize($holder);
                self::fail('A signing secret was serializable.');
            } catch (LogicException $error) {
                self::assertSame('Secrets cannot be serialized.', $error->getMessage());
            }
        }
        $upload = new Upload('private-canary.bin', "secret-canary\x00\xff");
        self::assertStringNotContainsString('canary', print_r($upload, true).json_encode($upload, JSON_THROW_ON_ERROR));
        self::assertSame(['size' => strlen($upload->bytes)], $upload->jsonSerialize());
        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            self::reject(static fn () => new Options(idempotencyKey: 'invalid-canary!'));
            self::reject(static fn () => new Upload("invalid-canary\r", 'file-canary'));
            self::reject(static fn () => Json::encode(['key-canary' => 'value-canary'], 1));
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Fails if a supposedly invalid request escaped the local checks or if a
     * sensitive fixture argument appeared in exception diagnostics.
     *
     * @param callable():mixed $action
     */
    private static function reject(callable $action): void
    {
        try {
            $action();
            self::fail('Expected a local argument error.');
        } catch (InputException $error) {
            self::assertStringNotContainsString('canary', print_r($error->getTrace(), true).$error);
        }
    }
}
