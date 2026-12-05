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
    public const int DEFAULT_MAX_RESPONSE_BYTES = 2_097_152;

    public const int DEFAULT_MAX_RESPONSE_TOKENS = 50_000;

    public const int DEFAULT_MAX_UPLOAD_BYTES = 67_108_864;

    public const int DEFAULT_MAX_REQUEST_BODY_BYTES = 4_194_304;

    public string $origin;

    public RequestOptions $requestOptions;

    /**
     * Accepts an HTTP origin on loopback when explicitly enabled for local testing.
     *
     * @param string $origin An HTTPS origin, with an optional port and trailing slash.
     * @param Credentials|null $credentials Required by the signed endpoint.
     * @param string|null $locale The default API response locale.
     * @param bool $allowInsecureLoopback Allows HTTP only on literal 127.0.0.0/8 or IPv6 ::1 hosts.
     * @param int $maxResponseBytes Maximum accepted response body size. The default transport enforces it on the raw entity during download.
     * @param int $timeoutSeconds Total timeout for the default Guzzle transport.
     * @param int $connectTimeoutSeconds Connection timeout for the default Guzzle transport.
     * @param int $maxResponseTokens Maximum JSON structural tokens accepted before decoding.
     * @param int $maxUploadBytes Maximum file-content bytes accepted for a multipart request.
     * @param int $maxRequestBodyBytes Maximum JSON request bytes accepted before dispatch.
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
        public int $maxResponseTokens = self::DEFAULT_MAX_RESPONSE_TOKENS,
        public int $maxUploadBytes = self::DEFAULT_MAX_UPLOAD_BYTES,
        public int $maxRequestBodyBytes = self::DEFAULT_MAX_REQUEST_BODY_BYTES,
    ) {
        if ($maxResponseBytes < 1 || $timeoutSeconds < 1 || $connectTimeoutSeconds < 1 || $maxResponseTokens < 1 || $maxUploadBytes < 1 || $maxRequestBodyBytes < 1) {
            throw new InvalidArgumentException('Response, upload, and transport limits must be positive integers.');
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
        $isLoopback = self::isLiteralLoopbackHost($host);
        if ($scheme !== 'https' && !($scheme === 'http' && $allowInsecureLoopback && $isLoopback)) {
            throw new InvalidArgumentException('The API origin must use HTTPS. HTTP requires an explicitly enabled loopback origin.');
        }

        $this->origin = rtrim($origin, '/');
        $this->requestOptions = new RequestOptions($locale);
    }

    /**
     * Recognizes loopback IP literals without consulting DNS or a hostname resolver.
     *
     * @param string $host The parsed URL host, including brackets around an IPv6 literal.
     * @return bool
     */
    private static function isLiteralLoopbackHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return str_starts_with($host, '127.');
        }

        if (!str_starts_with($host, '[') || !str_ends_with($host, ']')) {
            return false;
        }

        $address = substr($host, 1, -1);

        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
            && inet_pton($address) === inet_pton('::1');
    }
}
