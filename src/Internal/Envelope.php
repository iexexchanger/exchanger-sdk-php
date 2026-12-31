<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Exception\ApiException;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Exception\TransportException;
use IEXExchanger\Sdk\Metadata;
use IEXExchanger\Sdk\Response;
use JsonException;
use Psr\Http\Message\ResponseInterface;
use SensitiveParameter;
use stdClass;
use Throwable;

/**
 * Separates bounded HTTP reads from v3 envelope checks and resource-specific decoding.
 * Valid replies keep both the raw entity and the typed result. Invalid replies
 * expose bounded trace metadata so a caller can correlate a failure safely.
 *
 * @internal
 */
final readonly class Envelope
{
    /**
     * Copies the session's response policy for all resource decoders. A custom
     * client may have buffered the body already, so the SDK checks the returned
     * stream independently of any transport-level enforcement.
     *
     * @param Configuration $configuration Bounds shared by the HTTP handler and envelope reader.
     */
    public function __construct(#[SensitiveParameter] private Configuration $configuration)
    {
    }

    /**
     * Carries trace information into errors without retaining raw exceptions or
     * malformed payloads. Only success results reach the operation decoder.
     *
     * @template T
     *
     * @param ResponseInterface $response PSR-7 reply whose body is consumed and closed here.
     * @param callable(stdClass|list<mixed>):T $decode Operation-specific result validator.
     * @return Response<T> Original bytes, typed result and response metadata.
     *
     * @throws TransportException If the response stream fails before the read completes.
     * @throws ProtocolException For malformed envelopes, invalid results or oversized replies.
     * @throws ApiException When the API explicitly reports a rejected operation.
     */
    public function receive(#[SensitiveParameter] ResponseInterface $response, #[SensitiveParameter] callable $decode): Response
    {
        try {
            [$bytes, $http] = $this->read($response);
        } catch (ProtocolException $error) {
            throw $error;
        } catch (Throwable) {
            throw new TransportException();
        }
        if (!Json::withinTokens($bytes, $this->configuration->maxResponseTokens, $fieldCount)) {
            throw new ProtocolException('The response exceeds the JSON structure limit.', $http);
        }
        try {
            // Keep numeric tokens distinct from decimal strings even outside
            // the native integer range. The original bytes remain in raw().
            $envelope = json_decode($bytes, false, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ProtocolException('Expected a JSON response.', $http);
        }
        if ($fieldCount !== Json::fieldCount($envelope)) {
            throw new ProtocolException('Repeated field in the API response.', $http);
        }
        if (!$envelope instanceof stdClass || !is_string($envelope->message ?? null)
            || !($envelope->meta ?? null) instanceof stdClass
            || !is_string($envelope->meta->request_id ?? null)
            || !is_string($envelope->meta->correlation_id ?? null)
            || !is_string($envelope->meta->timestamp ?? null)
            || !Timestamp::valid($envelope->meta->timestamp)) {
            throw new ProtocolException('Incomplete response envelope.', $http);
        }
        $meta = new Metadata($http->httpStatus, $http->headers, $envelope->meta);
        if (($envelope->state ?? null) === 1) {
            $error = $envelope->error ?? null;
            if ($meta->httpStatus < 400
                || ($envelope->code ?? null) !== $meta->httpStatus
                || !$error instanceof stdClass
                || !is_string($error->code ?? null)
                || trim($error->code) === '') {
                throw new ProtocolException('Malformed API rejection.', $meta);
            }
            $details = $error->details ?? null;
            if ($details !== null && !$details instanceof stdClass && !(is_array($details) && array_is_list($details))) {
                throw new ProtocolException('Malformed API rejection.', $meta);
            }

            throw new ApiException($error->code, $envelope->message, $details, $meta, $error);
        }
        $result = $envelope->result ?? null;
        if (($envelope->state ?? null) !== 0 || $meta->httpStatus < 200 || $meta->httpStatus >= 300
            || (!$result instanceof stdClass && !(is_array($result) && array_is_list($result)))) {
            throw new ProtocolException('Inconsistent API success response.', $meta);
        }
        try {
            $data = $decode($result);
        } catch (ProtocolException $error) {
            throw new ProtocolException($error->getMessage(), $meta);
        }

        return new Response($data, $meta, $envelope->message, $bytes);
    }

    /**
     * Rewinds seekable responses and always releases the body, including on
     * header rejection or a non-progressing stream.
     *
     * At the exact limit a final one-byte read distinguishes EOF from an
     * oversized response, including replies without a Content-Length header.
     *
     * @param ResponseInterface $response Completed transfer whose headers and body still need validation.
     * @return array{string, Metadata} Raw JSON and the HTTP-only trace.
     *
     * @throws ProtocolException On redirects or invalid HTTP framing.
     * @throws TransportException If the stream stalls or ends before the declared length.
     */
    private function read(#[SensitiveParameter] ResponseInterface $response): array
    {
        $body = $response->getBody();
        try {
            $limit = $this->configuration->maxResponseBytes;
            $headers = new HeaderBlock($limit, $response->getStatusCode());
            $meta = $headers->read($response->getHeaders());
            if ($meta->httpStatus >= 300 && $meta->httpStatus < 400) {
                throw new ProtocolException('The API returned an unexpected redirect.', $meta);
            }
            if ($body->isSeekable()) {
                $body->rewind();
            }
            $bytes = '';
            while (true) {
                $chunk = $body->read(min(16_384, $limit - strlen($bytes)) + 1);
                if ($chunk === '') {
                    if ($body->eof()) {
                        break;
                    }
                    throw new TransportException();
                }
                if (strlen($chunk) > $limit - strlen($bytes)) {
                    throw new ProtocolException('The API response body exceeds the client size limit.', $meta);
                }
                $bytes .= $chunk;
            }

            // Guzzle's cURL handler detects incomplete transfers. An injected
            // handler can supply a stream that ends on a valid JSON boundary
            // even though the declared entity has not been fully received.
            $length = $meta->header('content-length');
            if ($length !== null) {
                $expected = (int) $length;
                if (strlen($bytes) < $expected) {
                    throw new TransportException();
                }
                if (strlen($bytes) > $expected) {
                    throw new ProtocolException('Response body exceeds its declared length.', $meta);
                }
            }

            return [$bytes, $meta];
        } finally {
            $body->close();
        }
    }
}
