<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use GuzzleHttp\Psr7\MultipartStream;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Utils;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Exception\ApiException;
use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Exception\TransportException;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Response;
use IEXExchanger\Sdk\Upload;
use Psr\Http\Message\RequestInterface;
use RuntimeException;
use SensitiveParameter;
use stdClass;
use Throwable;

/**
 * Coordinates a complete API call for any resource on this client.
 *
 * The operation catalog supplies the protocol rules. Resource methods provide
 * input and a result decoder. This session checks that the two agree, builds
 * one signed PSR-7 request and dispatches it through the shared Guzzle transport.
 * Decoders only see a result after the response envelope has passed validation.
 *
 * Calls retain no cursor, signature or idempotency key between attempts.
 * To recover a write, submit its saved bytes and operation key again.
 *
 * @internal
 */
final readonly class Session
{
    private GuzzleTransport $transport;
    private Envelope $envelope;

    /**
     * Shares transport and decoding limits across every resource. Construction
     * creates the handler stack without making an HTTP request.
     *
     * @param Configuration $configuration Connection settings and credential pair for one installation.
     *
     * @throws RuntimeException If the default transport is unavailable.
     */
    public function __construct(#[SensitiveParameter] private Configuration $configuration)
    {
        $this->transport = new GuzzleTransport($configuration);
        $this->envelope = new Envelope($configuration);
    }

    /**
     * Gives typed request builders the same byte allowance used for saved JSON.
     * This permits preflight accounting before allocating the encoded payload.
     *
     * @return int Maximum number of UTF-8 bytes in one JSON request.
     */
    public function maxRequestBodyBytes(): int
    {
        return $this->configuration->maxRequestBodyBytes;
    }

    /**
     * Validates operation arguments before dispatch and signs the same URI and
     * payload that the transport receives. The decoder sees only a success result.
     *
     * @template T
     *
     * @param Operation $operation Source of the method, URI, signing and body requirements.
     * @param callable(stdClass|list<mixed>):T $decode Validator for the envelope result.
     * @param array<string, int|string> $path Raw identifiers keyed by placeholder name.
     * @param array<string, mixed> $query Scalar or nested query values before percent encoding.
     * @param string|null $json Exact JSON for this attempt, including any saved whitespace.
     * @param string|null $key Explicit, caller-owned deduplication key for a required write.
     * @param Upload|null $upload Single file, mutually exclusive with a JSON body.
     * @param Options|null $options Per-call language, trace IDs and optional write key.
     * @return Response<T> Typed payload, HTTP metadata and the unmodified response bytes.
     *
     * @throws InputException If the call does not match its operation definition.
     * @throws TransportException If the outcome cannot be established.
     * @throws ProtocolException If the response violates the contract.
     * @throws ApiException If the API explicitly rejected the call.
     */
    public function request(
        Operation $operation,
        #[SensitiveParameter] callable $decode,
        #[SensitiveParameter] array $path = [],
        #[SensitiveParameter] array $query = [],
        #[SensitiveParameter] ?string $json = null,
        #[SensitiveParameter] ?string $key = null,
        #[SensitiveParameter] ?Upload $upload = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        $options ??= new Options();
        if ($operation->keyRequired() && $key === null) {
            throw new InputException('The operation requires a caller-owned idempotency key.');
        }
        if ($key !== null && $options->idempotencyKey !== null && $key !== $options->idempotencyKey) {
            throw new InputException('Conflicting idempotency keys.');
        }
        $key ??= $options->idempotencyKey;
        if ($key !== null) {
            Options::validateKey($key);
            if ($operation->method() === 'GET') {
                throw new InputException('Read operations do not accept idempotency keys.');
            }
        }
        if ($operation->signed() && $this->configuration->credentials === null) {
            throw new InputException('The operation requires credentials.');
        }
        if (($operation->body() === 'multipart') !== ($upload !== null)
            || ($json !== null && $operation->body() !== 'json')) {
            throw new InputException('The payload type does not match the requested operation.');
        }
        // A webhook test can use the server's default sample with no entity.
        if ($operation->body() === 'json' && $json === null && $operation !== Operation::SubscriptionsTest) {
            throw new InputException('The operation requires a JSON request body.');
        }
        if ($json !== null) {
            Json::validateObject($json, $this->maxRequestBodyBytes());
        }
        if ($upload !== null && strlen($upload->bytes) > $this->configuration->maxUploadBytes) {
            throw new InputException('The upload exceeds the configured byte limit.');
        }
        $encodedPath = Target::path($operation, $path);
        $encodedQuery = Target::query($query);
        try {
            $request = $this->assemble($operation, $encodedPath, $encodedQuery, $json, $upload, $key, $options);
        } catch (Throwable) {
            throw new TransportException();
        }

        $response = $this->transport->send($request);

        return $this->envelope->receive($response, $decode);
    }

    /**
     * Constructs an immutable PSR request. Multipart framing is transport-specific
     * and only the raw file contributes to the signed digest. Guzzle constructs
     * the URI representation and generates a fresh multipart boundary for each
     * transfer. Neither the JSON nor the query goes through a second encoder.
     *
     * @param Operation $operation Determines the HTTP verb and whether to sign this request.
     * @param string $path Already escaped path including the API prefix.
     * @param string $query Canonical query without a question mark.
     * @param string|null $json Previously validated request bytes.
     * @param Upload|null $upload File used instead of a JSON entity.
     * @param string|null $key Effective key after checking per-call options for conflicts.
     * @param Options $options Trace and language settings isolated to this attempt.
     * @return RequestInterface Final PSR-7 request for exactly one network attempt.
     */
    private function assemble(
        Operation $operation,
        #[SensitiveParameter] string $path,
        #[SensitiveParameter] string $query,
        #[SensitiveParameter] ?string $json,
        #[SensitiveParameter] ?Upload $upload,
        #[SensitiveParameter] ?string $key,
        #[SensitiveParameter] Options $options,
    ): RequestInterface {
        $config = $this->configuration;
        $uri = $config->origin.$path.($query === '' ? '' : '?'.$query);
        $headers = [
            'Accept' => 'application/json',
            'Accept-Encoding' => 'identity',
            'X-Locale' => $options->locale ?? $config->locale,
            'X-Request-Id' => $options->requestId,
            'X-Correlation-Id' => $options->correlationId,
            'Idempotency-Key' => $key,
        ];
        if ($upload !== null) {
            $body = new MultipartStream([
                [
                    'name' => 'file',
                    'filename' => $upload->name,
                    'contents' => Utils::streamFor($upload->bytes),
                    'headers' => ['Content-Type' => $upload->mediaType],
                ],
            ]);
            $headers['Content-Type'] = 'multipart/form-data; boundary='.$body->getBoundary();
        } else {
            $body = Utils::streamFor($json ?? '');
            if ($json !== null) {
                $headers['Content-Type'] = 'application/json';
            }
        }
        $request = new Request($operation->method(), $uri, [], $body);
        if ($operation->signed() && $config->credentials !== null) {
            $headers += $config->credentials->authorize(
                $operation->method(),
                $request->getUri()->getPath(),
                $request->getUri()->getQuery(),
                hash('sha256', $upload->bytes ?? $json ?? ''),
                $key,
            );
        }
        foreach ($headers as $name => $value) {
            if ($value !== null) {
                $request = $request->withHeader($name, $value);
            }
        }

        return $request;
    }
}
