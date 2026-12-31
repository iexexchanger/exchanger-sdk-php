<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Configuration;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * Checks the immutable SDK defaults before creating a Guzzle client. Numeric
 * loopback is the only opt-in exception to the HTTPS requirement.
 */
final class ConfigOriginTest extends TestCase
{
    /**
     * Accepts canonical IPv4 and IPv6 loopback literals only with explicit opt-in.
     */
    public function testInsecureLoopbackRequiresExplicitNumericHost(): void
    {
        foreach ([
            'http://127.0.0.1:8080',
            'http://127.42.0.1',
            'http://[::1]:8080',
            'http://[0:0:0:0:0:0:0:1]',
        ] as $origin) {
            self::assertSame($origin, (new Configuration($origin, allowLocalHttp: true))->origin);

            try {
                new Configuration($origin);
                self::fail('Plaintext loopback access must require explicit opt-in.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('HTTPS', $exception->getMessage());
            }
        }
    }

    /**
     * Rejects resolver-controlled names and non-loopback literals even with opt-in.
     */
    public function testInsecureLoopbackRejectsHostnamesAndRemoteAddresses(): void
    {
        foreach ([
            'http://localhost:8080',
            'http://LOCALHOST',
            'http://localhost.example',
            'http://127.0.0.1.example',
            'http://192.0.2.1',
            'http://[::2]',
            'http://[::ffff:127.0.0.1]',
        ] as $origin) {
            try {
                new Configuration($origin, allowLocalHttp: true);
                self::fail('The insecure loopback exception must reject this host.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('HTTPS', $exception->getMessage());
            }
        }
    }

    /**
     * Leaves HTTPS hostname origins available through the normal TLS path.
     */
    public function testHttpsHostnamesRemainAccepted(): void
    {
        self::assertSame('https://localhost:8443', (new Configuration('https://localhost:8443'))->origin);
    }

    /**
     * Rejects URL components that could override the versioned path or provide
     * hidden credentials. Each input is an origin argument without API settings.
     */
    #[TestWith(['https://example.test/api/v3'])]
    #[TestWith(['https://user:pass@example.test'])]
    #[TestWith(['https://example.test?modified=yes'])]
    #[TestWith(['https://example.test#fragment'])]
    #[TestWith(['https://example.test:65536'])]
    #[TestWith(['https://example.test:0'])]
    #[TestWith(['https://bad_host.test'])]
    #[TestWith(['https://[not-a-real-ip]'])]
    #[TestWith(['https://example.test//'])]
    public function testOriginMustBeUnambiguous(string $origin): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Configuration($origin);
    }

    /**
     * Guzzle's cURL handler uses milliseconds. A timeout that would truncate to
     * zero could disable the deadline altogether and must fail at configuration time.
     */
    public function testTimeoutAndSizeLimits(): void
    {
        $origin = 'https://example.test';
        foreach ([
            static fn () => new Configuration($origin, maxResponseBytes: 0),
            static fn () => new Configuration($origin, maxResponseTokens: 0),
            static fn () => new Configuration($origin, maxRequestBodyBytes: -1),
            static fn () => new Configuration($origin, maxUploadBytes: 0),
            static fn () => new Configuration($origin, timeoutSeconds: INF),
            static fn () => new Configuration($origin, connectTimeoutSeconds: NAN),
            static fn () => new Configuration($origin, locale: "fr\r\nBad"),
            static fn () => new Configuration($origin, timeoutSeconds: 0.0001),
        ] as $invalidConfiguration) {
            try {
                $invalidConfiguration();
                self::fail('An invalid session default was accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertNotSame('', $error->getMessage());
            }
        }
        self::assertSame(0.001, (new Configuration($origin, timeoutSeconds: 0.001))->timeoutSeconds);
    }
}
