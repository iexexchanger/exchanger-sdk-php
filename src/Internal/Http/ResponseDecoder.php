<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use IEXExchanger\Sdk\Api\Exception\ApiException;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Response;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Config;
use InvalidArgumentException;
use JsonException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use SensitiveParameter;
use stdClass;
use TypeError;

/**
 * Interprets the v3 response envelope independently of the endpoint's result schema.
 *
 * @internal
 */
final readonly class ResponseDecoder
{
    /**
     * Binds the response parser to the caller's explicit memory bound.
     *
     * @param int $maxResponseBytes
     * @param int $maxResponseTokens Maximum number of JSON structural characters outside strings.
     */
    public function __construct(
        private int $maxResponseBytes = Config::DEFAULT_MAX_RESPONSE_BYTES,
        private int $maxResponseTokens = Config::DEFAULT_MAX_RESPONSE_TOKENS,
    ) {
        if ($maxResponseBytes < 1 || $maxResponseTokens < 1) {
            throw new InvalidArgumentException('The response size and token limits must be positive.');
        }
    }

    /**
     * Preserves HTTP diagnostics and maps a successful result to the endpoint's public type.
     *
     * @template TResult
     *
     * @param ResponseInterface $http
     * @param callable(mixed, ResponseMetadata): TResult $decodeResult
     * @return Response<TResult>
     *
     * @throws ApiException If the API returned a structured rejection.
     * @throws ProtocolException If the status, body, or envelope does not match the API contract.
     */
    public function decode(#[SensitiveParameter] ResponseInterface $http, #[SensitiveParameter] callable $decodeResult): Response
    {
        $status = $http->getStatusCode();
        $headers = $http->getHeaders();
        if (ResponseHeaderBudget::exceeds($headers)) {
            $metadata = ResponseHeaderBudget::rejectionMetadata($http);
            $http->getBody()->close();

            throw new ProtocolException('The API response headers exceed the client size limit.', $metadata);
        }

        $retryAfter = $http->getHeader('Retry-After')[0] ?? null;
        $httpMetadata = new ResponseMetadata(
            httpStatus: $status,
            headers: $headers,
            requestId: $http->getHeader('X-Request-Id')[0] ?? null,
            correlationId: $http->getHeader('X-Correlation-Id')[0] ?? null,
            retryAfter: $retryAfter,
        );

        $body = $http->getBody();
        try {
            if ($status >= 300 && $status < 400) {
                throw new ProtocolException('The API origin returned a redirect.', $httpMetadata);
            }

            $envelope = $this->decodeJson($body, $httpMetadata);
        } finally {
            $body->close();
        }

        $meta = $envelope->meta ?? null;
        $message = $envelope->message ?? null;
        if (
            !$meta instanceof stdClass
            || !is_string($meta->request_id ?? null)
            || !is_string($meta->correlation_id ?? null)
            || !is_string($meta->timestamp ?? null)
            || !is_string($message)
        ) {
            throw new ProtocolException('The API response is missing envelope metadata or a message.', $httpMetadata);
        }

        $metadata = new ResponseMetadata(
            httpStatus: $status,
            headers: $headers,
            requestId: $meta->request_id,
            correlationId: $meta->correlation_id,
            timestamp: $meta->timestamp,
            retryAfter: $retryAfter,
            pagination: ($meta->pagination ?? null) instanceof stdClass ? $meta->pagination : null,
            filters: ($meta->filters ?? null) instanceof stdClass || (is_array($meta->filters ?? null) && array_is_list($meta->filters))
                ? $meta->filters
                : null,
            sort: is_array($meta->sort ?? null) && array_is_list($meta->sort) ? $meta->sort : null,
            summary: ($meta->summary ?? null) instanceof stdClass ? $meta->summary : null,
            envelope: $meta,
        );

        $state = $envelope->state ?? null;
        if ($state === 0 && $status >= 200 && $status < 300 && property_exists($envelope, 'result')) {
            try {
                $result = $decodeResult($envelope->result, $metadata);
            } catch (ProtocolException $exception) {
                // A fresh exception keeps the useful field message but drops
                // trace frames whose arguments held the raw result object.
                throw new ProtocolException($exception->getMessage(), $metadata);
            } catch (TypeError|JsonException) {
                // Malformed values can violate a DTO type or fail JSON re-encoding.
                // Do not chain either trace, which may contain raw response data.
                throw new ProtocolException('The API operation result could not be decoded.', $metadata);
            }

            return new Response($result, $message, $metadata);
        }

        $error = $envelope->error ?? null;
        if ($state === 1 && $status >= 400 && ($envelope->code ?? null) === $status && $error instanceof stdClass) {
            $errorCode = $error->code ?? null;
            $details = $error->details ?? null;
            if (is_string($errorCode) && $errorCode !== '' && ($details === null || $details === [] || $details instanceof stdClass)) {
                throw new ApiException($message, $errorCode, $details, $metadata);
            }
        }

        throw new ProtocolException('The API response state or payload does not match its HTTP status.', $metadata);
    }

    /**
     * Requires a JSON object while preserving every field supplied by the endpoint.
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return stdClass
     *
     * @throws ProtocolException If the operation result is not an object.
     */
    public static function object(#[SensitiveParameter] mixed $payload, #[SensitiveParameter] ResponseMetadata $metadata): stdClass
    {
        if (!$payload instanceof stdClass) {
            throw new ProtocolException('The API operation result must be a JSON object.', $metadata);
        }

        return $payload;
    }

    /**
     * Requires a JSON list while preserving the original item order and values.
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return list<mixed>
     *
     * @throws ProtocolException If the operation result is not a list.
     */
    public static function list(#[SensitiveParameter] mixed $payload, #[SensitiveParameter] ResponseMetadata $metadata): array
    {
        if (!is_array($payload) || !array_is_list($payload)) {
            throw new ProtocolException('The API operation result must be a JSON list.', $metadata);
        }

        return $payload;
    }

    /**
     * Reads a bounded JSON body and requires an object at the envelope boundary.
     *
     * @param StreamInterface $stream
     * @param ResponseMetadata $metadata
     * @return stdClass
     *
     * @throws ProtocolException If the stream cannot be read or the body is not an API envelope.
     */
    private function decodeJson(#[SensitiveParameter] StreamInterface $stream, #[SensitiveParameter] ResponseMetadata $metadata): stdClass
    {
        try {
            if ($stream->isSeekable()) {
                $stream->rewind();
            } elseif ($stream->tell() !== 0) {
                throw new ProtocolException('The API response stream cannot be read from its beginning.', $metadata);
            }
        } catch (RuntimeException) {
            throw new ProtocolException('The API response stream position could not be established.', $metadata);
        }

        $knownSize = $stream->getSize();
        if ($knownSize !== null && $knownSize > $this->maxResponseBytes) {
            throw new ProtocolException('The API response body exceeds the client size limit.', $metadata);
        }

        $content = '';
        do {
            try {
                $chunk = $stream->read(8192);
            } catch (RuntimeException) {
                throw new ProtocolException('The API response body could not be read.', $metadata);
            }

            if ($chunk === '' && !$stream->eof()) {
                throw new ProtocolException('The API response body ended unexpectedly.', $metadata);
            }

            $content .= $chunk;
            if (strlen($content) > $this->maxResponseBytes) {
                throw new ProtocolException('The API response body exceeds the client size limit.', $metadata);
            }
        } while (!$stream->eof());

        JsonTokenBudget::assertWithinLimit($content, $this->maxResponseTokens, $metadata);

        try {
            $decoded = json_decode($content, false, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (JsonException) {
            throw new ProtocolException('The API response body is not valid JSON.', $metadata);
        }

        if (!$decoded instanceof stdClass) {
            throw new ProtocolException('The API response must be a JSON object.', $metadata);
        }

        return $decoded;
    }
}
