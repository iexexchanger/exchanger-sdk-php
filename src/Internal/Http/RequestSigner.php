<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use IEXExchanger\Sdk\Credentials;
use Psr\Http\Message\RequestInterface;
use SensitiveParameter;

/**
 * Adds authentication headers for the Exchanger API HMAC v2 protocol.
 *
 * @internal
 */
final class RequestSigner
{
    private const string VERSION = 'v2';

    /**
     * Signs the finalized URL, payload digest, and idempotency key for one attempt.
     * The URI already contains the canonical query string sent to the server.
     *
     * @param RequestInterface $request
     * @param Credentials $credentials
     * @param string $payloadDigest SHA-256 of the JSON bytes, file contents, or empty payload.
     * @return RequestInterface
     */
    public function sign(
        #[SensitiveParameter] RequestInterface $request,
        #[SensitiveParameter] Credentials $credentials,
        string $payloadDigest,
    ): RequestInterface {
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        // Empty query and idempotency values still occupy their v2 fields.
        $canonical = implode("\n", [
            self::VERSION,
            $request->getMethod(),
            $request->getUri()->getPath(),
            $request->getUri()->getQuery(),
            $payloadDigest,
            $timestamp,
            $nonce,
            $request->getHeaderLine('Idempotency-Key'),
        ]);

        return $request
            ->withHeader('Authorization', 'Bearer '.$credentials->bearerToken())
            ->withHeader('X-Api-Signature-Version', self::VERSION)
            ->withHeader('X-Api-Timestamp', $timestamp)
            ->withHeader('X-Api-Nonce', $nonce)
            ->withHeader('X-Api-Signature', 'sha256='.hash_hmac('sha256', $canonical, $credentials->hmacSecret()));
    }
}
