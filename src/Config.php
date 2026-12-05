<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use IEXExchanger\Sdk\Api\RequestOptions;
use InvalidArgumentException;
use SensitiveParameter;

/**
 * Identifies one iEXExchanger installation and holds its request defaults.
 * The origin is validated before the client can attach any credentials.
 */
final readonly class Config
{
    public const int DEFAULT_MAX_RESPONSE_BYTES = 134_217_728;

    public string $origin;

    public RequestOptions $requestOptions;

    /**
     * Accepts an HTTP origin on loopback when explicitly enabled for local testing.
     *
     * @param string $origin An HTTPS origin, with an optional port and trailing slash.
     * @param Credentials|null $credentials Required by the signed endpoint.
     * @param string|null $locale The default API response locale.
     * @param bool $allowInsecureLoopback Allows HTTP on localhost, 127.0.0.1, or [::1].
     * @param int $maxResponseBytes Maximum accepted response body size. The default transport also enforces it during download.
     * @param int $timeoutSeconds Total timeout for the default Guzzle transport.
     * @param int $connectTimeoutSeconds Connection timeout for the default Guzzle transport.
     *
     * @throws InvalidArgumentException If the origin or locale is invalid.
     */
    public function __construct(
        #[SensitiveParameter] string $origin,
        #[SensitiveParameter] public ?Credentials $credentials = null,
        ?string $locale = null,
        bool $allowInsecureLoopback = false,
        public int $maxResponseBytes = self::DEFAULT_MAX_RESPONSE_BYTES,
        public int $timeoutSeconds = 30,
        public int $connectTimeoutSeconds = 5,
    ) {
        if ($maxResponseBytes < 1 || $timeoutSeconds < 1 || $connectTimeoutSeconds < 1) {
            throw new InvalidArgumentException('Response and transport limits must be positive integers.');
        }

        $parts = parse_url($origin);
        if (
            $parts === false
            || filter_var($origin, FILTER_VALIDATE_URL) === false
            || !isset($parts['scheme'], $parts['host'])
            || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || !in_array($parts['path'] ?? '', ['', '/'], true)
        ) {
            throw new InvalidArgumentException('The API origin must contain a scheme and a host, with an optional port.');
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $isLoopback = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
        if ($scheme !== 'https' && !($scheme === 'http' && $allowInsecureLoopback && $isLoopback)) {
            throw new InvalidArgumentException('The API origin must use HTTPS. HTTP requires an explicitly enabled loopback origin.');
        }

        $this->origin = rtrim($origin, '/');
        $this->requestOptions = new RequestOptions($locale);
    }
}
