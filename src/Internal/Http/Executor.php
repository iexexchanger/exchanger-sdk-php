<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use IEXExchanger\Sdk\Api\Exception\ApiException;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Exception\TransportException;
use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Response;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Api\Upload;
use IEXExchanger\Sdk\Config;
use InvalidArgumentException;
use JsonException;
use LogicException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RuntimeException;
use SensitiveParameter;

/**
 * Assembles and signs requests for one installation, then dispatches them through PSR-18.
 *
 * @internal
 */
final readonly class Executor
{
    private const string PREFIX = '/api/v3';

    public const int MAX_PATH_BYTES = 16_384;

    /**
     * Binds the request pipeline to the configured origin and transport.
     *
     * @param Config $config
     * @param ClientInterface $transport
     * @param RequestFactoryInterface $requestFactory
     * @param StreamFactoryInterface|null $streamFactory Optional when the request factory provides streams.
     */
    public function __construct(
        #[SensitiveParameter] private Config $config,
        private ClientInterface $transport,
        private RequestFactoryInterface $requestFactory,
        private ?StreamFactoryInterface $streamFactory = null,
    ) {
    }

    /**
     * Exposes the configured JSON ceiling to request types that must validate maps before conversion.
     *
     * @return int
     */
    public function maxRequestBodyBytes(): int
    {
        return $this->config->maxRequestBodyBytes;
    }

    /**
     * Issues a GET request to an SDK-owned API path.
     *
     * @template TResult
     *
     * @param string $path The endpoint path relative to the API prefix.
     * @param bool $signed Whether to attach Bearer and HMAC authentication.
     * @param RequestOptions|null $options
     * @param callable(mixed, ResponseMetadata): TResult $decodeResult
     * @param array<array-key, mixed> $query
     * @return Response<TResult>
     *
     * @throws LogicException If a signed request has no credentials.
     * @throws TransportException If the HTTP exchange could not be completed.
     * @throws ApiException If the API rejects the request.
     * @throws ProtocolException If the response is malformed.
     */
    public function get(
        #[SensitiveParameter] string $path,
        bool $signed,
        #[SensitiveParameter] ?RequestOptions $options,
        callable $decodeResult,
        #[SensitiveParameter] array $query = [],
    ): Response {
        return $this->request('GET', $path, $signed, $options, $decodeResult, query: $query);
    }

    /**
     * Serializes a request once and sends the exact representation bound to its signature.
     *
     * @template TResult
     *
     * @param string $method The HTTP method.
     * @param string $path The API-relative endpoint path with escaped segments.
     * @param bool $signed Whether to attach Bearer and HMAC authentication.
     * @param RequestOptions|null $options
     * @param callable(mixed, ResponseMetadata): TResult $decodeResult
     * @param array<array-key, mixed> $query
     * @param array<array-key, mixed>|object|string|null $body Structured JSON or exact pre-serialized JSON bytes.
     * @param Upload|null $upload A single file, mutually exclusive with the JSON body.
     * @return Response<TResult>
     *
     * @throws InvalidArgumentException If the path, query, or body is invalid.
     * @throws LogicException If a signed request has no credentials or the body cannot be initialized.
     * @throws TransportException If the HTTP exchange could not be completed.
     * @throws ApiException If the API rejects the request.
     * @throws ProtocolException If the response is malformed.
     */
    public function request(
        string $method,
        #[SensitiveParameter] string $path,
        bool $signed,
        #[SensitiveParameter] ?RequestOptions $options,
        callable $decodeResult,
        #[SensitiveParameter] array $query = [],
        #[SensitiveParameter] array|object|string|null $body = null,
        #[SensitiveParameter] ?Upload $upload = null,
    ): Response {
        if (strlen($path) > self::MAX_PATH_BYTES) {
            throw new InvalidArgumentException('The API request path exceeds the client size limit.');
        }

        if (!str_starts_with($path, '/') || strpbrk($path, "?#\r\n") !== false) {
            throw new InvalidArgumentException('The request path must be relative to the API prefix.');
        }

        // HTTP clients may remove dot segments after signing and send a
        // different path from the one covered by the request signature.
        if (preg_match('~(?:^|/)(?:\.|%2e){1,2}(?:/|$)~i', $path) === 1) {
            throw new InvalidArgumentException('The API request path must not contain navigation segments.');
        }

        $credentials = $this->config->credentials;
        if ($signed && $credentials === null) {
            throw new LogicException('Bearer and HMAC credentials are required for private API operations.');
        }

        $canonicalQuery = CanonicalQuery::encode($query);
        $url = $this->config->origin.self::PREFIX.$path;
        if ($canonicalQuery !== '') {
            $url .= '?'.$canonicalQuery;
        }

        $method = strtoupper($method);
        $request = $this->requestFactory->createRequest($method, $url)->withHeader('Accept', 'application/json');
        $locale = $options->locale ?? $this->config->requestOptions->locale;
        if ($locale !== null) {
            $request = $request->withHeader('X-Locale', $locale);
        }

        if ($options?->correlationId !== null) {
            $request = $request->withHeader('X-Correlation-Id', $options->correlationId);
        }

        $idempotencyKey = $options?->idempotencyKey;
        if ($idempotencyKey !== null) {
            if (!$signed || !in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                throw new InvalidArgumentException('An idempotency key requires a signed write operation.');
            }
            $request = $request->withHeader('Idempotency-Key', $idempotencyKey);
        }

        [$request, $digest] = $this->prepareBody($request, $body, $upload);
        if ($signed) {
            $request = (new RequestSigner())->sign($request, $credentials, $digest);
        }

        try {
            $response = $this->transport->sendRequest($request);
        } catch (ClientExceptionInterface) {
            // PSR-18 exceptions can carry the signed request, credentials, and file bytes.
            throw new TransportException('The API request could not be sent or its HTTP response could not be received.');
        }

        return (new ResponseDecoder($this->config->maxResponseBytes, $this->config->maxResponseTokens))
            ->decode($response, $decodeResult);
    }

    /**
     * Encodes structured JSON with the same serialization used for signed requests.
     *
     * @param array<array-key, mixed>|object $body
     * @param int $maxBytes Maximum encoded request bytes.
     * @return string
     *
     * @throws InvalidArgumentException If the input exceeds a budget or cannot be serialized to JSON.
     */
    public static function encodeJson(#[SensitiveParameter] array|object $body, int $maxBytes = Config::DEFAULT_MAX_REQUEST_BODY_BYTES): string
    {
        JsonRequestBudget::assertWithinLimit($body, $maxBytes);
        try {
            $encoded = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        } catch (JsonException) {
            throw new InvalidArgumentException('The API request body cannot be encoded as JSON.');
        }

        if (strlen($encoded) > $maxBytes) {
            throw new InvalidArgumentException('The API JSON request exceeds the configured body size limit.');
        }

        return $encoded;
    }

    /**
     * Produces the outgoing stream and digest according to the selected payload format.
     *
     * @param RequestInterface $request
     * @param array<array-key, mixed>|object|string|null $body
     * @param Upload|null $upload
     * @return array{RequestInterface, string}
     */
    private function prepareBody(
        #[SensitiveParameter] RequestInterface $request,
        #[SensitiveParameter] array|object|string|null $body,
        #[SensitiveParameter] ?Upload $upload,
    ): array {
        if ($upload !== null) {
            if ($body !== null || $request->getMethod() !== 'POST') {
                throw new InvalidArgumentException('A multipart upload requires a POST with a single file and no JSON body.');
            }

            // Even a temporary stream must receive bounded caller input before
            // any file bytes are copied or a network request can be issued.
            if (strlen($upload->contents) > $this->config->maxUploadBytes) {
                throw new InvalidArgumentException('The API upload exceeds the configured file size limit.');
            }

            $multipart = new MultipartBody($upload);

            return [$request->withBody($multipart->stream)->withHeader('Content-Type', $multipart->contentType), $multipart->digest];
        }

        if ($body === null) {
            return [$request, hash('sha256', '')];
        }

        if (is_string($body)) {
            if (strlen($body) > $this->config->maxRequestBodyBytes) {
                throw new InvalidArgumentException('The API JSON request exceeds the configured body size limit.');
            }
            if (!json_validate($body)) {
                throw new InvalidArgumentException('The supplied API request body is not valid JSON.');
            }

            $bytes = $body;
        } else {
            $bytes = self::encodeJson($body, $this->config->maxRequestBodyBytes);
        }

        return [$this->withBody($request, $bytes, 'application/json'), hash('sha256', $bytes)];
    }

    /**
     * Creates a ready-to-send stream without changing the serialized bytes.
     *
     * @param RequestInterface $request
     * @param string $bytes
     * @param string $contentType
     * @return RequestInterface
     *
     * @throws LogicException If the factory cannot prepare a writable stream.
     */
    private function withBody(
        #[SensitiveParameter] RequestInterface $request,
        #[SensitiveParameter] string $bytes,
        string $contentType,
    ): RequestInterface {
        try {
            $factory = $this->streamFactory;
            if ($factory === null && $this->requestFactory instanceof StreamFactoryInterface) {
                $factory = $this->requestFactory;
            }

            if ($factory !== null) {
                $stream = $factory->createStream($bytes);
            } else {
                $stream = $request->getBody();
                if (!$stream->isWritable() || !$stream->isSeekable() || $stream->getSize() !== 0) {
                    throw new LogicException('Provide a PSR-17 stream factory for requests that carry a body.');
                }

                if ($stream->write($bytes) !== strlen($bytes)) {
                    throw new LogicException('The API request body could not be written in full.');
                }
            }

            // PSR-17 does not prescribe the initial cursor of a populated stream.
            // A signed body must be sent from byte zero by every compliant transport.
            if ($stream->isSeekable()) {
                $stream->rewind();
            } elseif ($stream->tell() !== 0) {
                throw new LogicException('The API request body stream cannot be read from its beginning.');
            }
        } catch (RuntimeException) {
            throw new LogicException('The API request body stream could not be initialized.');
        }

        return $request->withBody($stream)->withHeader('Content-Type', $contentType);
    }
}
