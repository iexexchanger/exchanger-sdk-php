<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\HandlerStack;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Exception\TransportException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Config;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use SensitiveParameter;
use Throwable;

/**
 * Gives each default Guzzle request a separate bounded wire-response sink.
 *
 * The underlying client keeps its connection and total timeouts. Calling
 * send() with explicit no-redirect and no-HTTP-error options matches the
 * PSR-18 response behavior while allowing a per-request sink and header hook.
 *
 * @internal
 */
final readonly class BoundedGuzzleTransport implements ClientInterface
{
    private GuzzleClient $client;

    private BoundedCurlFactory $curlFactory;

    /**
     * Configures the default transport without changing signed request bytes.
     *
     * @param Config $config
     */
    public function __construct(#[SensitiveParameter] private Config $config)
    {
        if (!extension_loaded('curl') || !function_exists('curl_init') || !function_exists('curl_exec') || !function_exists('curl_version')) {
            throw new RuntimeException('The built-in transport requires PHP ext-curl with usable curl_init(), curl_exec(), and curl_version() functions.');
        }

        $curlVersion = curl_version();
        if (!is_array($curlVersion) || !is_int($curlVersion['version_number'] ?? null) || $curlVersion['version_number'] < 0x080300) {
            throw new RuntimeException('The built-in transport requires libcurl 8.3.0 or newer.');
        }

        // Guzzle's automatic handler selection may fall back to PHP streams,
        // whose response-header buffering is outside the body-size limit.
        $this->curlFactory = new BoundedCurlFactory();
        $curlHandler = new CurlHandler(['handle_factory' => $this->curlFactory]);
        $guardedHandler = function (#[SensitiveParameter] RequestInterface $request, #[SensitiveParameter] array $options) use ($curlHandler) {
            try {
                return $curlHandler($request, $options);
            } catch (Throwable $exception) {
                // CurlHandler skips CurlFactory::release() if curl_exec() throws.
                // Remove the request-local handle before the exception escapes.
                $guard = $options['iex_response_header_guard'] ?? null;
                if ($guard instanceof CurlHeaderGuard) {
                    $this->curlFactory->discardAborted($guard);
                }

                throw $exception;
            }
        };
        $clientOptions = [
            'handler' => HandlerStack::create($guardedHandler),
            'connect_timeout' => $config->connectTimeoutSeconds,
            'timeout' => $config->timeoutSeconds,
            'allow_redirects' => false,
            'http_errors' => false,
            'debug' => false,
            'cookies' => false,
            'verify' => true,
        ];
        if (strncasecmp($config->origin, 'http://', 7) === 0) {
            // An explicitly enabled loopback HTTP origin must not be routed
            // through HTTP_PROXY or a proxy configured in the environment.
            $clientOptions['proxy'] = '';
        }

        $this->client = new GuzzleClient($clientOptions);
    }

    /**
     * Sends the prepared request and bounds the response entity before any
     * content decoding. A rejection includes available HTTP headers.
     *
     * @param RequestInterface $request
     * @return ResponseInterface
     *
     * @throws ProtocolException If the response exceeds the configured limit.
     * @throws ClientExceptionInterface If the HTTP exchange fails.
     */
    public function sendRequest(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    {
        $sink = new BoundedResponseSink($this->config->maxResponseBytes);
        $guard = new CurlHeaderGuard();
        $responseHead = null;
        $responseHeadersExceeded = false;
        $headerLimitExceeded = false;
        $unsupportedEncoding = false;

        try {
            // Signature v2 does not cover Accept-Encoding. Asking for identity
            // also prevents an intermediary from selecting compression by default.
            $request = $request->withHeader('Accept-Encoding', 'identity');

            return $this->client->send($request, [
                'allow_redirects' => false,
                'http_errors' => false,
                'decode_content' => false,
                'iex_response_header_guard' => $guard,
                'sink' => $sink,
                'on_headers' => function (#[SensitiveParameter] ResponseInterface $response) use (&$responseHead, &$responseHeadersExceeded, &$headerLimitExceeded, &$unsupportedEncoding): void {
                    $responseHead = $response;
                    if (ResponseHeaderBudget::exceeds($response->getHeaders())) {
                        $responseHeadersExceeded = true;

                        throw new RuntimeException('The API response headers exceed the client size limit.');
                    }

                    if (self::contentLengthExceeds($response, $this->config->maxResponseBytes)) {
                        $headerLimitExceeded = true;

                        throw new RuntimeException('The API response body exceeds the client size limit.');
                    }

                    if (!self::hasIdentityEncoding($response)) {
                        $unsupportedEncoding = true;

                        throw new RuntimeException('The API response uses an unsupported content encoding.');
                    }
                },
            ]);
        } catch (Throwable $exception) {
            $sink->close();
            if ($exception instanceof ResponseHeaderLimitExceeded) {
                throw new ProtocolException('The API response headers exceed the client size limit.', $guard->metadata());
            }

            if ($responseHeadersExceeded && $responseHead instanceof ResponseInterface) {
                throw new ProtocolException(
                    'The API response headers exceed the client size limit.',
                    ResponseHeaderBudget::rejectionMetadata($responseHead),
                );
            }

            if ($headerLimitExceeded || $sink->exceeded() || $unsupportedEncoding) {
                $metadata = self::metadataFromHeaders($responseHead);
                if ($metadata->httpStatus >= 300 && $metadata->httpStatus < 400) {
                    throw new ProtocolException('The API origin returned a redirect.', $metadata);
                }

                if ($unsupportedEncoding) {
                    throw new ProtocolException('The API response uses an unsupported content encoding.', $metadata);
                }

                throw new ProtocolException('The API response body exceeds the client size limit.', $metadata);
            }

            if ($exception instanceof ClientExceptionInterface) {
                throw $exception;
            }

            // A transport-level callback may throw a non-PSR exception. Keep the
            // signed request and any implementation details out of its message.
            throw new TransportException('The API request could not be sent or its HTTP response could not be received.');
        }
    }

    /**
     * Compares the response entity length without integer overflow. The sink
     * measures the same raw entity bytes when no length is available.
     *
     * @param ResponseInterface $response
     * @param int $limit
     * @return bool
     */
    private static function contentLengthExceeds(#[SensitiveParameter] ResponseInterface $response, int $limit): bool
    {
        $lengths = $response->getHeader('Content-Length');
        if (count($lengths) !== 1 || preg_match('/\A[0-9]+\z/', $lengths[0]) !== 1) {
            return false;
        }

        $length = ltrim($lengths[0], '0');
        $limitText = (string) $limit;

        return strlen($length) > strlen($limitText)
            || (strlen($length) === strlen($limitText) && strcmp($length, $limitText) > 0);
    }

    /**
     * Allows only uncompressed entities, including an explicit identity label.
     *
     * @param ResponseInterface $response
     * @return bool
     */
    private static function hasIdentityEncoding(#[SensitiveParameter] ResponseInterface $response): bool
    {
        return in_array(strtolower(trim($response->getHeaderLine('Content-Encoding'))), ['', 'identity'], true);
    }

    /**
     * Retains only HTTP diagnostics available before an oversized body aborts.
     *
     * @param ResponseInterface|null $response
     * @return ResponseMetadata
     */
    private static function metadataFromHeaders(#[SensitiveParameter] ?ResponseInterface $response): ResponseMetadata
    {
        if ($response === null) {
            return new ResponseMetadata(httpStatus: 0, headers: []);
        }

        return new ResponseMetadata(
            httpStatus: $response->getStatusCode(),
            headers: $response->getHeaders(),
            requestId: $response->getHeader('X-Request-Id')[0] ?? null,
            correlationId: $response->getHeader('X-Correlation-Id')[0] ?? null,
            retryAfter: $response->getHeader('Retry-After')[0] ?? null,
        );
    }
}
