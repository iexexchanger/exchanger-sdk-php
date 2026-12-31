<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Examples;

use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exchanger;
use Throwable;

require_once dirname(__DIR__).'/vendor/autoload.php';

/**
 * Shares input checks and terminal output across the REST examples.
 * Commands select their own printable fields and keep raw responses private.
 */
final class Console
{
    /**
     * Runs one command with a fresh client and prints the selected JSON fields.
     * The public command never reads a bearer token or signing secret.
     *
     * @param callable(Exchanger): array<string, mixed> $command
     * @param bool $signed
     * @return void
     */
    public static function run(callable $command, bool $signed = true): void
    {
        if (PHP_SAPI !== 'cli') {
            http_response_code(404);
            exit;
        }

        try {
            $configuration = new Configuration(
                origin: self::required('IEX_SDK_ORIGIN'),
                credentials: $signed ? new Credentials(
                    apiKey: self::required('IEX_SDK_BEARER_TOKEN'),
                    secret: self::required('IEX_SDK_HMAC_SECRET'),
                ) : null,
                allowLocalHttp: getenv('IEX_SDK_ALLOW_INSECURE_LOOPBACK') === '1',
            );

            $summary = $command(new Exchanger($configuration));
            echo json_encode($summary, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
        } catch (Throwable) {
            self::stop('Command failed. Check configuration, scopes and input.');
        }
    }

    /**
     * Preserves the original bytes of a nonblank setting, including secrets.
     *
     * @param string $name
     * @return string|null
     */
    public static function optional(string $name): ?string
    {
        $value = getenv($name);

        return $value === false || trim($value) === '' ? null : $value;
    }

    /**
     * Stops before sending a request if the command lacks a required input.
     *
     * @param string $name
     * @return string
     */
    public static function required(string $name): string
    {
        return self::optional($name) ?? self::stop("Set {$name} before running this command.");
    }

    /**
     * Rejects nonpositive or out-of-range catalog IDs before converting to int.
     *
     * @return positive-int
     */
    public static function routeId(): int
    {
        $value = self::required('IEX_SDK_ROUTE_ID');
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || (string) $id !== $value) {
            self::stop('IEX_SDK_ROUTE_ID must be a positive integer.');
        }

        return $id;
    }

    /**
     * Reports a short diagnostic and fails the command. Only pass local messages
     * that contain no request values, server responses or filesystem paths.
     *
     * @param string $message
     * @return never
     */
    public static function stop(string $message): never
    {
        fwrite(STDERR, $message.PHP_EOL);
        exit(1);
    }
}
