<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use InvalidArgumentException;
use SensitiveParameter;

/**
 * Holds the Bearer token and HMAC secret issued together for one integration.
 * The secret is stored as issued and used directly as the signing key.
 */
final readonly class Credentials
{
    /**
     * Validates that the token is safe to use as a single HTTP header value.
     *
     * @param string $bearerToken The issued API token, without the Bearer prefix.
     * @param string $hmacSecret The issued HMAC secret.
     *
     * @throws InvalidArgumentException If either credential is missing or the token contains non-visible ASCII.
     */
    public function __construct(
        #[SensitiveParameter] private string $bearerToken,
        #[SensitiveParameter] private string $hmacSecret,
    ) {
        if (preg_match('/\A[\x21-\x7e]+\z/', $bearerToken) !== 1 || $hmacSecret === '') {
            throw new InvalidArgumentException('A valid Bearer token and a non-empty HMAC secret are required.');
        }
    }

    /**
     * Returns the token for the Authorization header of a private request.
     *
     * @return string
     */
    public function bearerToken(): string
    {
        return $this->bearerToken;
    }

    /**
     * Returns the original signing key so the request signer can compute a digest.
     *
     * @return string
     */
    public function hmacSecret(): string
    {
        return $this->hmacSecret;
    }

    /**
     * Redacts credential fields in diagnostic object dumps.
     *
     * @return array{bearerToken: string, hmacSecret: string}
     */
    public function __debugInfo(): array
    {
        return ['bearerToken' => '[redacted]', 'hmacSecret' => '[redacted]'];
    }
}
