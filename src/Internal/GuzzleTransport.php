<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use GuzzleHttp\RequestOptions;
use GuzzleHttp\TransferStats;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Exception\TransportException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use SensitiveParameter;
use Throwable;

/**
 * Sends a prepared request through the Guzzle 8 handler stack for this client.
 *
 * The session has already chosen the route and signed the request. Transport
 * options must preserve that decision, including the original query and file
 * bytes. Each call gets its own response stream, header budget and error state.
 * Only the Guzzle client and connection settings live across calls.
 *
 * A successful transfer hands the open PSR-7 body to Envelope::receive().
 * Failed transfers expose a bounded SDK error instead of a Guzzle exception
 * that might retain authentication headers or customer data.
 *
 * @internal
 */
final readonly class GuzzleTransport
{
    private ClientInterface $http;

    /**
     * Uses the supplied client as-is or creates one synchronous cURL stack
     * for the lifetime of this Exchanger. Middleware belongs on that stack
     * so every resource uses the same connection pool and timeout policy.
     *
     * @param Configuration $configuration Transfer deadlines, size limits and optional dedicated client.
     *
     * @throws RuntimeException If PHP cannot execute the default cURL handler.
     */
    public function __construct(#[SensitiveParameter] private Configuration $configuration)
    {
        if ($configuration->http === null && !function_exists('curl_exec')) {
            throw new RuntimeException('The default Guzzle handler requires PHP ext-curl with curl_exec enabled.');
        }
        $this->http = $configuration->http ?? new Client([
            'handler' => HandlerStack::create(new CurlHandler()),
        ]);
    }

    /**
     * Sends one request using Guzzle's synchronous API and a bounded PSR-7 sink.
     * The header callback can reject a response before its body arrives. The
     * sink catches chunked messages that have no declared length.
     *
     * Guzzle wraps callback failures in exceptions that may include the signed
     * request. Reconstruct only the local diagnostic after leaving the handler
     * stack so that credentials and third-party stack arguments remain private.
     *
     * @param RequestInterface $request Fully signed PSR-7 request with final body bytes.
     * @return ResponseInterface Reply ready for envelope validation and decoding.
     *
     * @throws ProtocolException For invalid framing or an oversized entity.
     * @throws TransportException If the handler fails without a usable response.
     */
    public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    {
        $limit = $this->configuration->maxResponseBytes;
        $buffer = Utils::streamFor();
        $meta = null;
        $problem = null;
        $sink = FnStream::decorate($buffer, [
            'write' => static function (#[SensitiveParameter] string $chunk) use ($buffer, $limit, &$problem): int {
                if (strlen($chunk) > $limit - $buffer->tell()) {
                    // Returning a short write tells Guzzle's handler to abort the download.
                    $problem = 'The API response body exceeds the client size limit.';

                    return 0;
                }

                return $buffer->write($chunk);
            },
        ]);
        $onHeaders = static function (
            #[SensitiveParameter] ResponseInterface $response,
        ) use ($limit, &$meta, &$problem): void {
            try {
                $meta = (new HeaderBlock($limit, $response->getStatusCode()))->read($response->getHeaders());
            } catch (ProtocolException $error) {
                $meta = $error->meta;
                $problem = $error->getMessage();
                $response->getBody()->close();

                throw $error;
            }
        };

        try {
            $response = $this->http->send($request, [
                RequestOptions::PROTOCOLS => [$request->getUri()->getScheme()],
                RequestOptions::ALLOW_REDIRECTS => false,
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::DECODE_CONTENT => false,
                RequestOptions::STREAM => false,
                RequestOptions::COOKIES => false,
                RequestOptions::DEBUG => false,
                RequestOptions::EXPECT => false,
                RequestOptions::VERIFY => true,
                RequestOptions::PROXY => '',
                // Override any query default with the already signed string.
                // A parameter array would ask Guzzle to encode it a second time.
                RequestOptions::QUERY => $request->getUri()->getQuery(),
                RequestOptions::HEADERS => null,
                RequestOptions::AUTH => false,
                RequestOptions::BODY => null,
                RequestOptions::JSON => null,
                RequestOptions::TIMEOUT => $this->configuration->timeoutSeconds,
                RequestOptions::CONNECT_TIMEOUT => $this->configuration->connectTimeoutSeconds,
                RequestOptions::ON_HEADERS => $onHeaders,
                RequestOptions::SINK => $sink,
                RequestOptions::ON_STATS => static function (#[SensitiveParameter] TransferStats $stats): void {
                    // End incomplete transfers before a handler can repeat a signed request.
                    if (!$stats->hasResponse() || $stats->getHandlerErrorData()) {
                        throw new TransportException();
                    }
                },
            ]);
        } catch (Throwable) {
            $sink->close();
            if ($problem !== null) {
                throw new ProtocolException($problem, $meta);
            }
            throw new TransportException();
        }
        if ($problem !== null) {
            $response->getBody()->close();
            throw new ProtocolException($problem, $meta);
        }

        return $response;
    }
}
