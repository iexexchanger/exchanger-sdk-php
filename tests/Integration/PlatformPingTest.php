<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Integration;

use DateTimeImmutable;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Psr7\HttpFactory;
use IEXExchanger\Sdk\Client;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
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
        $client = new Client(
            new Config(
                origin: $origin,
                credentials: new Credentials(bearerToken: $token, hmacSecret: $secret),
                allowInsecureLoopback: in_array($host, ['127.0.0.1', 'localhost', '[::1]'], true),
            ),
            new HttpClient(['timeout' => 10, 'connect_timeout' => 5]),
            new HttpFactory(),
        );

        $public = $client->platform()->ping();
        $private = $client->platform()->privatePing();
        $secondPrivate = $client->platform()->privatePing();

        foreach ([$public, $private, $secondPrivate] as $response) {
            self::assertSame(200, $response->metadata->httpStatus);
            self::assertSame('ok', $response->result->status);
            self::assertNotSame('', $response->result->siteName);
            self::assertNotNull($response->metadata->requestId);
            self::assertNotSame('', $response->metadata->requestId);
            self::assertNotNull($response->metadata->correlationId);
            self::assertNotSame('', $response->metadata->correlationId);
            self::assertNotFalse(DateTimeImmutable::createFromFormat(DATE_ATOM, $response->result->time));
        }

        self::assertSame($public->result->siteName, $private->result->siteName);
        self::assertSame($private->result->siteName, $secondPrivate->result->siteName);
        self::assertNotSame($private->metadata->requestId, $secondPrivate->metadata->requestId);
    }
}
