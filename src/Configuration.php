<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\RequestOptions;
use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Redacted;
use JsonSerializable;
use SensitiveParameter;

/**
 * Configures one API origin, one Guzzle client and request defaults for all
 * resources of an Exchanger instance. Construct the client once and reuse it
 * across calls to let Guzzle manage its connection pool.
 *
 * A shared configuration sets the locale, deadlines and resource limits. Pass
 * an Options object to an individual resource method to override the locale
 * or supply trace identifiers without changing another request.
 *
 * For custom middleware, pass a dedicated Guzzle client as the http argument.
 * Its handler must honor on_headers and sink, preserve the signed URI and body,
 * and avoid retries or logging request headers. The SDK explicitly disables
 * redirects, cookie storage, proxy discovery and automatic content decoding.
 * Keep form_params and multipart out of client defaults. Guzzle would replace
 * the SDK's final PSR-7 body after the request signature had been calculated.
 *
 * Here the French locale applies only to the health check. The next operation
 * uses English and the same Guzzle instance.
 *
 *     $http = new \GuzzleHttp\Client();
 *     $settings = new Configuration(
 *         origin: 'https://example.test',
 *         credentials: $credentials,
 *         locale: 'en',
 *         http: $http,
 *         timeoutSeconds: 15.0,
 *     );
 *     $client = new Exchanger($settings);
 *     $availability = $client->system->check(new Options(locale: 'fr'));
 *     $profile = $client->account->profile();
 *
 * For a standard connection, omit http. Each Exchanger then creates one Guzzle
 * handler stack for all of its resources. To share a pool between instances,
 * supply the same dedicated Guzzle client when constructing their configurations.
 */
final readonly class Configuration implements JsonSerializable
{
    use Redacted;

    public const int DEFAULT_MAX_REQUEST_BODY_BYTES = 1_048_576;

    public string $origin;

    /**
     * Accepts HTTPS origins without paths, query, credentials or fragments. The
     * plaintext exception is restricted to explicitly enabled numeric loopback IPs.
     *
     * The request limit applies to encoded JSON, while the upload limit counts
     * file bytes before multipart framing. Response limits apply even to injected
     * HTTP clients after they hand back a PSR-7 body. Timeouts must cover at
     * least one millisecond so the handler cannot truncate them to zero.
     *
     * @param string $origin API site origin without the /api/v3 prefix.
     * @param Credentials|null $credentials Optional for public operations.
     * @param string|null $locale Default X-Locale value, overridable per call.
     * @param bool $allowLocalHttp Enable HTTP on numeric loopback addresses for local tests.
     * @param ClientInterface|null $http Dedicated Guzzle client, or null for the built-in Guzzle handler stack.
     * @param int $maxResponseBytes Maximum number of entity bytes retained for one response.
     * @param int $maxResponseTokens Maximum JSON delimiters outside quoted strings.
     * @param int $maxRequestBodyBytes Maximum size for both freshly encoded and saved JSON.
     * @param int $maxUploadBytes Maximum permitted file size before request construction.
     * @param float $timeoutSeconds Total transfer deadline passed to Guzzle.
     * @param float $connectTimeoutSeconds Connection deadline within the total timeout.
     *
     * @throws InputException For an invalid origin, locale, resource limit or conflicting Guzzle body encoder.
     */
    public function __construct(
        #[SensitiveParameter] string $origin,
        #[SensitiveParameter] public ?Credentials $credentials = null,
        public ?string $locale = null,
        bool $allowLocalHttp = false,
        #[SensitiveParameter] public ?ClientInterface $http = null,
        public int $maxResponseBytes = 8_388_608,
        public int $maxResponseTokens = 100_000,
        public int $maxRequestBodyBytes = self::DEFAULT_MAX_REQUEST_BODY_BYTES,
        public int $maxUploadBytes = 16_777_216,
        public float $timeoutSeconds = 30.0,
        public float $connectTimeoutSeconds = 5.0,
    ) {
        $this->origin = self::normalizeOrigin($origin, $allowLocalHttp);
        Options::validateLocale($locale);

        if ($http instanceof Client) {
            foreach ([RequestOptions::FORM_PARAMS, RequestOptions::MULTIPART] as $encoder) {
                if ($http->getConfig($encoder) !== null) {
                    throw new InputException("Remove the Guzzle {$encoder} default before signing SDK requests.");
                }
            }
        }


        foreach ([$maxResponseBytes, $maxResponseTokens, $maxRequestBodyBytes, $maxUploadBytes] as $limit) {
            if ($limit < 1) {
                throw new InputException('Resource limits must be positive.');
            }
        }
        foreach ([$timeoutSeconds, $connectTimeoutSeconds] as $timeout) {
            if (!is_finite($timeout) || $timeout < 0.001 || $timeout > 2_147_483) {
                throw new InputException('Timeouts must be between one millisecond and 2,147,483 seconds.');
            }
        }
    }

    /**
     * Validates the authority and strips a single optional trailing slash before
     * resource paths are appended. Numeric IPv6 loopback spellings are compared
     * as binary addresses, avoiding any dependency on DNS or host aliases.
     *
     * @param string $origin Caller-supplied scheme, host and optional port.
     * @param bool $allowLocalHttp Opt-in for isolated numeric loopback servers.
     * @return string Origin suitable for concatenating a versioned absolute path.
     *
     * @throws InputException If the origin is malformed or outside the TLS policy.
     */
    private static function normalizeOrigin(#[SensitiveParameter] string $origin, bool $allowLocalHttp): string
    {
        if (preg_match('~\A(https?)://(\[[A-Fa-f0-9:]+\]|[A-Za-z0-9.-]+)(?::([0-9]{1,5}))?/?\z~', $origin, $parts) !== 1) {
            throw new InputException('Expected an HTTPS origin without a path.');
        }
        $host = trim($parts[2], '[]');
        $validHost = str_starts_with($parts[2], '[')
            ? filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)
            : filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME);
        if ($validHost === false || (isset($parts[3]) && ((int) $parts[3] < 1 || (int) $parts[3] > 65535))) {
            throw new InputException('Invalid host or port in HTTPS origin.');
        }
        if ($parts[1] === 'http') {
            $ipv4 = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && str_starts_with($host, '127.');
            $ipv6 = str_contains($host, ':') && inet_pton($host) === inet_pton('::1');
            if (!$allowLocalHttp || (!$ipv4 && !$ipv6)) {
                throw new InputException('HTTPS is required outside explicitly enabled numeric loopback addresses.');
            }
        }

        return rtrim($origin, '/');
    }
}
