<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Config;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Keeps the local HTTP testing exception limited to numeric loopback destinations.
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
            self::assertSame($origin, (new Config($origin, allowInsecureLoopback: true))->origin);

            try {
                new Config($origin);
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
                new Config($origin, allowInsecureLoopback: true);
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
        self::assertSame('https://localhost:8443', (new Config('https://localhost:8443'))->origin);
    }
}
