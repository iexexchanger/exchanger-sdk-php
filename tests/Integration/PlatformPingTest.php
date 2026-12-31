<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Integration;

use DateTimeImmutable;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exchanger;
use PHPUnit\Framework\TestCase;

/**
 * Verifies both ping operations against an explicitly configured test installation.
 */
final class PlatformPingTest extends TestCase
{
    /**
     * Checks that real credentials authorize consecutive signed requests with fresh nonces.
     */
    public function testPingsAgainstConfiguredInstallation(): void
    {
        $origin = getenv('IEX_SDK_TEST_ORIGIN');
        if ($origin === false || $origin === '') {
            self::markTestSkipped('Set IEX_SDK_TEST_ORIGIN to opt in to an HTTP smoke test.');
        }

        $token = getenv('IEX_SDK_TEST_BEARER_TOKEN');
        $secret = getenv('IEX_SDK_TEST_HMAC_SECRET');
        if ($token === false || $token === '' || $secret === false || $secret === '') {
            self::fail('The HTTP smoke test requires both Bearer and HMAC credentials.');
        }

        $host = parse_url($origin, PHP_URL_HOST);
        $client = new Exchanger(
            new Configuration(
                origin: $origin,
                credentials: new Credentials(apiKey: $token, secret: $secret),
                allowLocalHttp: in_array($host, ['127.0.0.1', 'localhost', '[::1]'], true),
            ),
        );

        $public = $client->system->check();
        $private = $client->system->authenticate();
        $secondPrivate = $client->system->authenticate();

        foreach ([$public, $private, $secondPrivate] as $response) {
            self::assertSame(200, $response->meta->httpStatus);
            self::assertSame('ok', $response->data->status);
            self::assertNotSame('', $response->data->siteName);
            self::assertNotNull($response->meta->requestId);
            self::assertNotSame('', $response->meta->requestId);
            self::assertNotNull($response->meta->correlationId);
            self::assertNotSame('', $response->meta->correlationId);
            self::assertNotFalse(DateTimeImmutable::createFromFormat(DATE_ATOM, $response->data->time));
        }

        self::assertSame($public->data->siteName, $private->data->siteName);
        self::assertSame($private->data->siteName, $secondPrivate->data->siteName);
        self::assertNotSame($private->meta->requestId, $secondPrivate->meta->requestId);
    }
}
