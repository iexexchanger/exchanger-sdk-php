<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use IEXExchanger\Sdk\Exception\InputException;
use LogicException;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * Holds the integration bearer token and HMAC secret outside normal object exports.
 * A configured session uses this pair only for operations marked as signed in
 * the catalog. Public methods never send credentials or compute a signature.
 */
final readonly class Credentials
{
    private SensitiveParameterValue $token;
    private SensitiveParameterValue $signingKey;

    /**
     * Keeps the secret byte-for-byte and rejects malformed bearer values before
     * they reach an HTTP header. Both values are retained in opaque containers.
     *
     * @param string $apiKey Complete bearer token without the Bearer prefix.
     * @param string $secret HMAC key as issued for this integration.
     *
     * @throws InputException When either value is missing or the token contains whitespace.
     */
    public function __construct(#[SensitiveParameter] string $apiKey, #[SensitiveParameter] string $secret)
    {
        if (preg_match('/\A[!-~]{1,8192}\z/', $apiKey) !== 1 || trim($secret) === '') {
            throw new InputException('Expected a bearer token and a nonempty signing secret.');
        }
        $this->token = new SensitiveParameterValue($apiKey);
        $this->signingKey = new SensitiveParameterValue($secret);
    }

    /**
     * Signs the final URI components, payload digest and optional key using a fresh
     * nonce per attempt. The final empty line is significant for unkeyed calls.
     *
     * @param string $method Uppercase HTTP verb from the operation catalog.
     * @param string $path Encoded request path including the API version.
     * @param string $query Canonical query without a leading question mark.
     * @param string $digest Lowercase SHA-256 digest of the signed bytes.
     * @param string|null $key Durable write key shared with the Idempotency-Key header.
     * @return array<string, string> Private headers for this single transfer.
     *
     * @throws \Random\RandomException When a fresh nonce cannot be generated.
     *
     * @internal
     */
    public function authorize(
        string $method,
        #[SensitiveParameter] string $path,
        #[SensitiveParameter] string $query,
        string $digest,
        #[SensitiveParameter] ?string $key,
    ): array {
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $canonical = implode("\n", ['v2', $method, $path, $query, $digest, $timestamp, $nonce, $key ?? '']);
        /** @var string $token */
        $token = $this->token->getValue();
        /** @var string $secret */
        $secret = $this->signingKey->getValue();

        return [
            'Authorization' => 'Bearer '.$token,
            'X-Api-Timestamp' => $timestamp,
            'X-Api-Nonce' => $nonce,
            'X-Api-Signature-Version' => 'v2',
            'X-Api-Signature' => 'sha256='.hash_hmac('sha256', $canonical, $secret),
        ];
    }

    /**
     * Prevents accidental persistence of credentials in serialized jobs and caches.
     * Resolve the signing pair from the application's secret store in each worker.
     *
     * @return never
     *
     * @throws LogicException Whenever serialization is attempted.
     */
    public function __serialize(): never
    {
        throw new LogicException('Secrets cannot be serialized.');
    }
}
