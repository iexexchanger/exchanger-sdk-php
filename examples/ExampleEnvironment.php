<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Examples;

use IEXExchanger\Sdk\Client;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use JsonException;
use RuntimeException;

require_once dirname(__DIR__).'/vendor/autoload.php';

/**
 * Centralizes safe environment parsing and client construction for examples.
 * Credentials are read only at runtime and are never included in example output.
 */
final class ExampleEnvironment
{
    /**
     * Creates a public or signed client using Guzzle's built-in transport.
     *
     * @param bool $signed
     * @return Client
     */
    public static function client(bool $signed): Client
    {
        $credentials = $signed
            ? new Credentials(
                bearerToken: self::secret('IEX_SDK_BEARER_TOKEN'),
                hmacSecret: self::secret('IEX_SDK_HMAC_SECRET'),
            )
            : null;

        return new Client(new Config(
            origin: self::required('IEX_SDK_ORIGIN'),
            credentials: $credentials,
            allowInsecureLoopback: getenv('IEX_SDK_ALLOW_INSECURE_LOOPBACK') === '1',
        ));
    }

    /**
     * Returns a non-empty trimmed value without echoing its contents on failure.
     *
     * @param string $name
     * @return string
     */
    public static function required(string $name): string
    {
        $value = getenv($name);
        if ($value === false || trim($value) === '') {
            throw new RuntimeException(sprintf('%s must be set.', $name));
        }

        return trim($value);
    }

    /**
     * Returns a non-empty optional input, or null when it is absent.
     *
     * @param string $name
     * @return string|null
     */
    public static function optional(string $name): ?string
    {
        $value = getenv($name);

        return $value === false || trim($value) === '' ? null : trim($value);
    }

    /**
     * Parses a positive resource ID without accepting a partial numeric string.
     *
     * @param string $name
     * @return int
     */
    public static function positiveId(string $name): int
    {
        $id = filter_var(self::required($name), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new RuntimeException(sprintf('%s must be a positive decimal ID.', $name));
        }

        return $id;
    }

    /**
     * Prints deliberately selected response fields as readable JSON.
     *
     * @param array<string, mixed> $value
     * @return void
     *
     * @throws JsonException If a selected value cannot be represented as JSON.
     */
    public static function output(array $value): void
    {
        echo json_encode($value, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL;
    }

    /**
     * Requires an explicit switch before any example creates a resource.
     *
     * @return void
     */
    public static function requireWritesEnabled(): void
    {
        if (getenv('IEX_SDK_ALLOW_WRITES') !== '1') {
            throw new RuntimeException('Set IEX_SDK_ALLOW_WRITES=1 to send a state-changing request.');
        }
    }

    /**
     * Preserves a credential's exact bytes while rejecting an empty value.
     *
     * @param string $name
     * @return string
     */
    public static function secret(string $name): string
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            throw new RuntimeException(sprintf('%s must be set.', $name));
        }

        return $value;
    }
}
