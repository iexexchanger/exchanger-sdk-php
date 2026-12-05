<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use IEXExchanger\Sdk\Internal\SensitiveString;
use InvalidArgumentException;
use SensitiveParameter;

/**
 * Holds the Bearer token and HMAC secret issued together for one integration.
 * The secret is stored as issued and used directly as the signing key.
 */
final readonly class Credentials
{
    private SensitiveString $bearerToken;

    private SensitiveString $hmacSecret;

    /**
     * Validates that the token is safe to use as a single HTTP header value.
     *
     * @param string $bearerToken The issued API token, without the Bearer prefix.
     * @param string $hmacSecret The issued HMAC secret.
     *
     * @throws InvalidArgumentException If either credential is missing or the token contains non-visible ASCII.
     */
    public function __construct(
        #[SensitiveParameter] string $bearerToken,
        #[SensitiveParameter] string $hmacSecret,
    ) {
        if (preg_match('/\A[\x21-\x7e]+\z/', $bearerToken) !== 1 || $hmacSecret === '') {
            throw new InvalidArgumentException('A valid Bearer token and a non-empty HMAC secret are required.');
        }

        $this->bearerToken = new SensitiveString($bearerToken);
        $this->hmacSecret = new SensitiveString($hmacSecret);
    }

    /**
     * Returns the token for the Authorization header of a private request.
     *
     * @return string
     */
    public function bearerToken(): string
    {
        return $this->bearerToken->reveal();
    }

    /**
     * Returns the original signing key so the request signer can compute a digest.
     *
     * @return string
     */
    public function hmacSecret(): string
    {
        return $this->hmacSecret->reveal();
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
