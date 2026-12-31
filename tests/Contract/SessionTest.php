<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exception\ApiException;
use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Exception\TransportException;
use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Session;
use IEXExchanger\Sdk\Internal\Value;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Upload;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use RuntimeException;
use stdClass;

/**
 * Captures the outgoing PSR-7 request after Guzzle has applied client defaults.
 * Recomputing the signature from that request detects changes to the path,
 * query string and payload introduced by the transport.
 */
final class SessionTest extends TestCase
{
    private const string SUCCESS = '{"state":0,"message":"ok","result":{},"meta":{"request_id":"r","correlation_id":"c","timestamp":"2026-12-31T07:30:00Z","filters":[],"pagination":{"page":1},"extension":true}}';

    /**
     * Exercises a replay with opaque whitespace, a binary upload and a nested signed query.
     */
    public function testRequestBytesAndReplay(): void
    {
        $http = new MockHandler();
        $history = [];
        $session = $this->session($http, $history);
        for ($index = 0; $index < 6; $index++) {
            $http->append(new Response(200, [], self::SUCCESS));
        }
        $session->request(Operation::SystemCheck, self::decode(...));
        self::assertFalse($history[0]->hasHeader('Authorization'));
        $session->request(Operation::HistoryList, self::decode(...), query: [
            'sort' => ['-id'],
            'filter' => ['b' => false, 'a' => [2 => 'café!']],
            'cursor' => '+/= ',
            'omit' => null,
        ]);
        $query = 'cursor=%2B%2F%3D%20&filter%5Ba%5D%5B2%5D=caf%C3%A9%21&filter%5Bb%5D=0&sort%5B0%5D=-id';
        self::assertSame($query, $history[1]->getUri()->getQuery());
        self::assertSignature($history[1], '', '');
        $json = " {\n\"amount\": \"0.00123000\", \"snapshot\": {}} \n";
        $key = 'stable-order-key';
        foreach ([2, 3] as $index) {
            $reply = $session->request(Operation::ExchangeSubmit, self::decode(...), json: $json, key: $key, options: new Options(locale: 'fr'));
            self::assertSame('fr', $history[$index]->getHeaderLine('X-Locale'));
            self::assertSame($json, (string) $history[$index]->getBody());
            self::assertSignature($history[$index], $json, $key);
            self::assertSame('r', $reply->meta->requestId);
            self::assertTrue($reply->meta->raw->extension);
            self::assertSame([], $reply->meta->raw->filters);
            self::assertSame(1, $reply->meta->pagination?->page);
            self::assertSame(self::SUCCESS, $reply->raw());
        }
        self::assertNotSame($history[2]->getHeaderLine('X-Api-Nonce'), $history[3]->getHeaderLine('X-Api-Nonce'));
        $bytes = "binary\xff\r\n\0";
        foreach ([4, 5] as $index) {
            $session->request(Operation::PaymentsAttachReceipt, self::decode(...), ['order' => 'a/b%'], key: 'receipt-key', upload: new Upload('receipt.pdf', $bytes, 'application/pdf'));
            $request = $history[$index];
            self::assertSame('/api/v3/private/exchange/orders/a%2Fb%25/receipts', $request->getUri()->getPath());
            $multipart = (string) $request->getBody();
            self::assertStringContainsString('name="file"; filename="receipt.pdf"', $multipart);
            self::assertStringContainsString('Content-Type: application/pdf', $multipart);
            self::assertStringNotContainsString('Content-Length:', $multipart);
            self::assertSame((string) strlen($multipart), $request->getHeaderLine('Content-Length'));
            self::assertStringContainsString("\r\n\r\n".$bytes."\r\n", $multipart);
            self::assertSignature($request, $bytes, 'receipt-key');
        }
        self::assertNotSame($history[4]->getHeaderLine('Content-Type'), $history[5]->getHeaderLine('Content-Type'));
    }

    /**
     * Uses an injected client whose defaults would otherwise rewrite the request.
     * Verifies the same client handles each call and per-attempt options cannot
     * propagate to another request, including the unsigned public endpoint.
     */
    public function testGuzzleDefaultsAndPerRequestOverrides(): void
    {
        $mock = new MockHandler([
            new Response(200, [
                'Idempotency-Replayed' => 'true',
                'X-RateLimit-Limit' => '120',
                'X-Api-Quota-Month-Remaining' => 'unlimited',
            ], self::SUCCESS),
            new Response(200, [], self::SUCCESS),
            new Response(200, [], self::SUCCESS),
        ]);
        $http = new Client([
            'handler' => HandlerStack::create($mock),
            'headers' => ['Authorization' => 'not-a-real-token', 'X-Locale' => 'de'],
            'auth' => ['unwanted-user', 'unused'],
            'body' => 'unused body',
            'query' => ['changed' => 'yes'],
            'json' => ['unwanted' => true],
            'allow_redirects' => true,
            'http_errors' => true,
        ]);
        $session = new Session(new Configuration(
            'https://example.test',
            new Credentials('1|token-canary', 'secret-canary'),
            locale: 'en',
            http: $http,
            timeoutSeconds: 7.5,
            connectTimeoutSeconds: 2.5,
        ));
        $reply = $session->request(
            Operation::SubscriptionsTest,
            self::decode(...),
            options: new Options('correlation-123', 'fr', 'request-123', 'test-sample-key'),
        );
        $signed = $mock->getLastRequest();
        self::assertNotNull($signed);
        self::assertSame('fr', $signed->getHeaderLine('X-Locale'));
        self::assertSame('request-123', $signed->getHeaderLine('X-Request-Id'));
        self::assertSame('correlation-123', $signed->getHeaderLine('X-Correlation-Id'));
        self::assertSame('', (string) $signed->getBody());
        self::assertSame('', $signed->getUri()->getQuery());
        self::assertSignature($signed, '', 'test-sample-key');
        self::assertTrue($reply->meta->idempotencyReplayed);
        self::assertSame('120', $reply->meta->rateLimit()['limit']);
        self::assertSame('unlimited', $reply->meta->quota()['monthRemaining']);

        $session->request(Operation::HistoryList, self::decode(...), query: ['cursor' => '+/= ']);
        $search = $mock->getLastRequest();
        self::assertNotNull($search);
        self::assertSame('cursor=%2B%2F%3D%20', $search->getUri()->getQuery());
        self::assertSignature($search, '', '');

        $session->request(Operation::SystemCheck, self::decode(...));
        $public = $mock->getLastRequest();
        self::assertNotNull($public);
        self::assertSame('en', $public->getHeaderLine('X-Locale'));
        foreach (['Authorization', 'X-Api-Signature', 'Idempotency-Key', 'X-Correlation-Id', 'X-Request-Id'] as $privateHeader) {
            self::assertFalse($public->hasHeader($privateHeader));
        }
        $options = $mock->getLastOptions();
        self::assertSame(['https'], $options['protocols'] ?? null);
        self::assertSame(7.5, $options['timeout']);
        self::assertSame(2.5, $options['connect_timeout']);
        foreach (['allow_redirects', 'http_errors', 'debug', 'decode_content'] as $option) {
            self::assertFalse($options[$option]);
        }
        self::assertCount(0, $mock);
    }

    /**
     * Guzzle encodes form and multipart defaults during dispatch. Letting
     * either one replace a signed body would invalidate a private request.
     * Reject those defaults at configuration time, before the first transfer.
     *
     * @return void
     */
    public function testRejectsInjectedBodyEncoders(): void
    {
        $mock = new MockHandler([new Response(200, [], self::SUCCESS)]);
        $clients = [
            new Client(['handler' => $mock, 'form_params' => ['name' => 'unexpected']]),
            new Client(['handler' => $mock, 'multipart' => [['name' => 'file', 'contents' => 'unexpected']]]),
        ];

        foreach ($clients as $client) {
            try {
                new Configuration('https://example.test', http: $client);
                self::fail('A body encoder must not override the signed request.');
            } catch (InputException $exception) {
                self::assertStringNotContainsString('unexpected', $exception->getMessage());
                self::assertCount(1, $mock);
            }
        }
    }

    /**
     * The transport can use HTTP only for a loopback origin explicitly
     * enabled by the caller. Restrict Guzzle to that one configured scheme.
     *
     * @return void
     */
    public function testLocalRequestHasOneAllowedProtocol(): void
    {
        $mock = new MockHandler([new Response(200, [], self::SUCCESS)]);
        $session = new Session(new Configuration(
            origin: 'http://127.0.0.1:8080',
            allowLocalHttp: true,
            http: new Client(['handler' => HandlerStack::create($mock)]),
        ));

        $session->request(Operation::SystemCheck, self::decode(...));

        self::assertSame(['http'], $mock->getLastOptions()['protocols'] ?? null);
    }

    /**
     * Ensures a malformed response, excessive upload or unknown transfer outcome
     * never causes another dispatch. The read cap applies to a Guzzle mock just
     * as it does to the default network handler.
     */
    public function testBudgetsAndSingleAttempt(): void
    {
        $mock = new MockHandler([
            new Response(200, ['X-Request-Id' => 'trace-id'], self::SUCCESS),
            new Response(200, [], self::SUCCESS),
        ]);
        $session = new Session(new Configuration(
            'https://example.test',
            new Credentials('1|token-canary', 'secret-canary'),
            http: new Client(['handler' => HandlerStack::create($mock)]),
            maxResponseBytes: strlen(self::SUCCESS) - 1,
            maxRequestBodyBytes: 2,
            maxUploadBytes: 3,
        ));
        foreach ([
            static fn () => $session->request(Operation::PaymentsAttachReceipt, self::decode(...), ['order' => 1], key: 'file-test-key', upload: new Upload('file', '1234')),
            static fn () => $session->request(Operation::ExchangeSubmit, self::decode(...), json: '{} ', key: 'order-test-key'),
        ] as $attempt) {
            try {
                $attempt();
                self::fail('An excessive request reached Guzzle.');
            } catch (InputException) {
                self::assertCount(2, $mock);
            }
        }
        try {
            $session->request(Operation::ExchangeSubmit, self::decode(...), json: '{}', key: 'order-test-key');
            self::fail('Expected the response body to exceed the byte limit.');
        } catch (ProtocolException $error) {
            self::assertSame('trace-id', $error->meta?->requestId);
            self::assertCount(1, $mock);
        }
    }

    /**
     * A response can contain one-time values absent from the typed data. Routine
     * output and native exports must not reveal the original envelope bytes.
     */
    public function testOpaqueResponseStorage(): void
    {
        $http = new MockHandler();
        $history = [];
        $session = $this->session($http, $history);
        $bytes = str_replace('"state":0', '"state":0,"new_private_field":"secret-canary"', self::SUCCESS);
        $http->append(new Response(200, [], $bytes));
        $response = $session->request(Operation::SystemCheck, self::decode(...));
        self::assertSame($bytes, $response->raw());
        self::assertStringNotContainsString('secret-canary', var_export($response, true));
        self::assertStringNotContainsString('secret-canary', json_encode($response, JSON_THROW_ON_ERROR));
        $this->expectException(\LogicException::class);
        serialize($response);
    }

    /**
     * Ensures invalid inputs cannot trigger any I/O.
     */
    public function testRejectionsBeforeDispatch(): void
    {
        $http = new MockHandler();
        $history = [];
        $session = $this->session($http, $history);
        foreach ([
            static fn () => $session->request(Operation::ExchangeSubmit, self::decode(...), json: '{}'),
            static fn () => $session->request(Operation::ExchangeSubmit, self::decode(...), json: '[]', key: 'order-key'),
            static fn () => $session->request(Operation::ExchangeSubmit, self::decode(...), json: '{}', key: 'bad!'),
            static fn () => $session->request(Operation::OrdersFind, self::decode(...), ['order' => '..']),
            static fn () => $session->request(Operation::OrdersFind, self::decode(...), ['order' => str_repeat(' ', 2_731)]),
            static fn () => $session->request(Operation::HistoryList, self::decode(...), query: ['bad[key]' => 1]),
            static fn () => new Upload("bad\rname", 'private'),
        ] as $send) {
            try {
                $send();
                self::fail('Invalid request was accepted.');
            } catch (InputException) {
                self::assertSame([], $history);
            }
        }
    }

    /**
     * Preserves localized server data for explicit access without exposing it in logs.
     */
    public function testFaultsAndLimits(): void
    {
        $http = new MockHandler();
        $history = [];
        $session = $this->session($http, $history);
        $http->append(new Response(429, ['Retry-After' => '9'], '{"state":1,"message":"private message","code":429,"error":{"code":"future_limit","details":{}},"meta":{"request_id":"r","correlation_id":"c","timestamp":"2026-12-31T07:30:00Z"}}'));
        try {
            $session->request(Operation::SystemCheck, self::decode(...));
            self::fail('Expected an API error.');
        } catch (ApiException $error) {
            self::assertSame('future_limit', $error->errorCode);
            self::assertSame('private message', $error->localizedMessage);
            self::assertInstanceOf(stdClass::class, $error->details);
            self::assertSame('9', $error->meta->retryAfter);
            self::assertStringNotContainsString('private message', print_r($error, true).json_encode($error, JSON_THROW_ON_ERROR).$error);
        }
        foreach ([
            new Response(302, ['Location' => 'https://elsewhere.test']),
            new Response(502, [], '<html>'),
            new Response(200, ['Content-Encoding' => 'gzip'], self::SUCCESS),
            new Response(200, ['X-Flood' => str_repeat('v', 70_000)], self::SUCCESS),
        ] as $response) {
            $http->append($response);
            try {
                $session->request(Operation::SystemCheck, self::decode(...));
                self::fail('Invalid response was accepted.');
            } catch (ProtocolException $error) {
                self::assertSame($response->getStatusCode(), $error->meta?->httpStatus);
                self::assertFalse($response->getBody()->isReadable());
            }
        }
        $http->append(new RuntimeException('transport-canary'));
        try {
            $session->request(Operation::SystemAuthenticate, self::decode(...));
            self::fail('The simulated network fault was swallowed.');
        } catch (TransportException $error) {
            self::assertNull($error->getPrevious());
            self::assertStringNotContainsString('canary', (string) $error);
        }
        self::assertCount(6, $history);
    }

    /**
     * Recovery code relies on a single decision about an earlier write. The
     * handler may keep repeated fields separate or join them with a comma.
     * Neither representation provides a trustworthy replay indicator.
     *
     * @param list<string> $values Replay fields received on the same response.
     * @return void
     */
    #[TestWith([['false', 'true']])]
    #[TestWith([['true, false']])]
    #[TestWith([['unknown']])]
    public function testAmbiguousReplayDoesNotReachTheCaller(array $values): void
    {
        $response = new Response(200, [
            'X-Request-Id' => 'trace-replay',
            'Idempotency-Replayed' => $values,
        ], self::SUCCESS);
        $history = [];
        $session = $this->session(new MockHandler([$response]), $history);

        try {
            $session->request(Operation::ExchangeSubmit, self::decode(...), json: '{}', key: 'replay-check');
            self::fail('A caller cannot reconcile an ambiguous replay.');
        } catch (ProtocolException $error) {
            self::assertSame('trace-replay', $error->meta?->requestId);
            self::assertCount(1, $history);
            self::assertFalse($response->getBody()->isReadable());
        }
    }

    /**
     * A complete JSON object alone does not prove that a custom handler has
     * received the entire entity. Compare the declared size with the bytes
     * actually delivered to the decoder, even for streams without a known size.
     *
     * @param int $difference Extra bytes promised by the response header.
     * @return void
     */
    #[TestWith([1])]
    #[TestWith([-1])]
    public function testCustomHandlerCannotReturnAnIncompleteEntity(int $difference): void
    {
        $length = strlen(self::SUCCESS) + $difference;
        $response = new Response(200, ['Content-Length' => (string) $length], self::SUCCESS);
        $history = [];
        $session = $this->session(new MockHandler([$response]), $history);

        $this->expectException($difference > 0 ? TransportException::class : ProtocolException::class);
        $session->request(Operation::SystemCheck, self::decode(...));
    }

    /**
     * Reject a reply before the operation decoder can interpret an overwritten
     * field or pass an invalid timestamp to the application's reconciliation job.
     *
     * @param string $original Exact fragment in the successful response.
     * @param string $replacement Conflicting fields or an invalid calendar date.
     * @return void
     */
    #[TestWith(['"state":0', '"state":1,"st\u0061te":0'])]
    #[TestWith(['"result":{}', '"result":{"rows":[{"id":1,"id":2}]}'])]
    #[TestWith(['2026-12-31T07:30:00Z', '2026-02-29T07:30:00Z'])]
    public function testRejectsAmbiguousEnvelope(string $original, string $replacement): void
    {
        $body = str_replace($original, $replacement, self::SUCCESS);
        self::assertNotSame(self::SUCCESS, $body);
        $history = [];
        $session = $this->session(new MockHandler([new Response(200, [], $body)]), $history);

        $this->expectException(ProtocolException::class);
        $session->request(Operation::SystemCheck, self::decode(...));
    }

    /**
     * A response that claims both a successful status and an API rejection
     * must not be classified as a definitive decision about a submitted order.
     *
     * @return void
     */
    public function testSuccessfulStatusCannotConfirmRejection(): void
    {
        $body = str_replace('"state":0', '"state":1,"code":200,"error":{"code":"rejected","details":null}', self::SUCCESS);
        $history = [];
        $session = $this->session(new MockHandler([new Response(200, [], $body)]), $history);

        $this->expectException(ProtocolException::class);
        $session->request(Operation::ExchangeSubmit, self::decode(...), json: '{}', key: 'rejection-check');
    }

    /**
     * A JSON integer outside the native range must never turn into an accepted
     * decimal string. Only explicitly quoted values satisfy string contracts.
     */
    public function testOversizedIntegerCannotBecomeMoneyText(): void
    {
        $http = new MockHandler();
        $history = [];
        $session = $this->session($http, $history);
        $body = str_replace('"result":{}', '"result":{"amount":18446744073709551616}', self::SUCCESS);
        $http->append(new Response(200, [], $body));

        $this->expectException(ProtocolException::class);
        $session->request(Operation::ExchangeQuote, Value::field('amount', Value::text(...)), json: '{}');
    }

    /**
     * A rejection must carry explicit details, even when no fields are available.
     * An invalid response retains its HTTP context and never triggers a replay.
     *
     * @param string $error
     * @return void
     */
    #[TestWith(['{"code":"future_limit"}'])]
    #[TestWith(['{"code":"future_limit","details":[]}'])]
    public function testRejectsMalformedErrorDetails(string $error): void
    {
        $http = new MockHandler();
        $history = [];
        $session = $this->session($http, $history);
        $body = str_replace('"state":0', '"state":1,"code":429,"error":'.$error, self::SUCCESS);
        $http->append(new Response(429, ['Retry-After' => '9'], $body));

        try {
            $session->request(Operation::SystemCheck, self::decode(...));
            self::fail('Malformed API rejection was accepted.');
        } catch (ProtocolException $exception) {
            self::assertSame(429, $exception->meta?->httpStatus);
            self::assertSame('9', $exception->meta->retryAfter);
            self::assertCount(1, $history);
        }
    }

    /**
     * Rejects an inconsistent HTTP status before application code can act on a
     * purported server error. The trace remains accessible for investigation.
     */
    public function testRejectsContradictoryErrorStatus(): void
    {
        $http = new MockHandler();
        $history = [];
        $session = $this->session($http, $history);
        $body = str_replace('"state":0', '"state":1,"code":401,"error":{"code":"invalid_signature","details":null}', self::SUCCESS);
        $http->append(new Response(429, [], $body));

        $this->expectException(ProtocolException::class);
        $session->request(Operation::SystemAuthenticate, self::decode(...));
    }

    /**
     * Produces a deterministic object response for the protocol-only assertions.
     *
     * @param stdClass|list<mixed> $value
     */
    public static function decode(stdClass|array $value): stdClass
    {
        self::assertInstanceOf(stdClass::class, $value);

        return $value;
    }

    /**
     * Records final Guzzle requests and supplies synthetic integration credentials.
     * The handler stack contains normal Guzzle middleware so redirect and error
     * handling are exercised even for queued responses.
     *
     * @param MockHandler $http Scripted server replies and transfer failures.
     * @param list<RequestInterface> $history Captured requests in dispatch order.
     */
    private function session(MockHandler $http, array &$history): Session
    {
        $stack = HandlerStack::create($http);
        $stack->push(Middleware::mapRequest(static function (RequestInterface $request) use (&$history): RequestInterface {
            $history[] = $request;

            return $request;
        }));
        $client = new Client(['handler' => $stack]);

        return new Session(new Configuration(
            'https://example.test',
            new Credentials('1|token-canary', 'secret-canary'),
            http: $client,
        ));
    }

    /**
     * Computes the protocol digest exclusively from transmitted parameters and fixture data.
     */
    private static function assertSignature(RequestInterface $request, string $bytes, string $key): void
    {
        self::assertSame('Bearer 1|token-canary', $request->getHeaderLine('Authorization'));
        self::assertSame('v2', $request->getHeaderLine('X-Api-Signature-Version'));
        self::assertSame($key, $request->getHeaderLine('Idempotency-Key'));
        $canonical = implode("\n", [
            'v2', $request->getMethod(), $request->getUri()->getPath(), $request->getUri()->getQuery(),
            hash('sha256', $bytes), $request->getHeaderLine('X-Api-Timestamp'), $request->getHeaderLine('X-Api-Nonce'), $key,
        ]);
        self::assertSame('sha256='.hash_hmac('sha256', $canonical, 'secret-canary'), $request->getHeaderLine('X-Api-Signature'));
    }
}
