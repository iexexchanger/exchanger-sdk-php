<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Model\SubscriptionSecret;
use IEXExchanger\Sdk\Model\TestDelivery;
use IEXExchanger\Sdk\Model\WebhookDelivery;
use IEXExchanger\Sdk\Model\WebhookEndpoint;
use IEXExchanger\Sdk\Model\WebhookEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks the protocol metadata returned by webhook management endpoints.
 * A missing subscription version, an archived delivery and a newly queued
 * test delivery each have distinct rules for the presence of version fields.
 */
final class WebhookVersionsTest extends TestCase
{
    /**
     * Exercises the same record decoders used for list, detail and write responses.
     * Invalid protocol fields must prevent callers from trusting a partial record.
     *
     * @param class-string<Record> $model Decoder selected by the corresponding resource.
     * @param array<string, mixed> $wire Valid synthetic fields with one protocol violation.
     */
    #[DataProvider('invalidVersions')]
    public function testUnsupportedProtocolIsRejected(string $model, array $wire): void
    {
        $this->expectException(ProtocolException::class);
        $model::decode((object) $wire);
    }

    /**
     * Varies payload and signature fields separately so validating one cannot
     * conceal a missing check on the other. An omitted version is allowed only
     * for an endpoint and cannot explicitly be set to null there.
     *
     * @return iterable<string, array{class-string<Record>, array<string, mixed>}>
     */
    public static function invalidVersions(): iterable
    {
        yield 'unsupported endpoint version' => [
            WebhookEndpoint::class, ['payload_version' => 'v1'] + self::endpoint(),
        ];
        yield 'explicit null endpoint version' => [
            WebhookEndpoint::class, ['payload_version' => null] + self::endpoint(),
        ];
        yield 'unsupported provisioning algorithm' => [
            SubscriptionSecret::class, ['signing_algorithm' => 'hmac-sha256-v1', 'secret' => 'fixture'] + self::endpoint(),
        ];
        yield 'unsupported event version' => [
            WebhookEvent::class, ['payload' => (object) ['payload_version' => 'v3']] + self::event(),
        ];
        foreach (['payload_version', 'signature_version'] as $field) {
            yield 'unsupported archived '.$field => [
                WebhookDelivery::class, [$field => 'v1'] + self::delivery(),
            ];
            yield 'unsupported test '.$field => [
                TestDelivery::class, [$field => 'v1'] + self::delivery(),
            ];
            yield 'null test '.$field => [
                TestDelivery::class, [$field => null] + self::delivery(),
            ];
            $missing = self::delivery();
            unset($missing[$field]);
            yield 'missing archived '.$field => [WebhookDelivery::class, $missing];
        }
    }

    /**
     * Ensures an existing destination can be inspected even if the server omits
     * its optional version. Neither a protocol nor an attempt is inferred locally.
     */
    public function testSubscriptionWithoutVersionAndRetiredDeliveryRemainReadable(): void
    {
        $endpoint = WebhookEndpoint::decode((object) self::endpoint());
        self::assertNull($endpoint->payloadVersion);

        $archived = WebhookDelivery::decode((object) ([
            'payload_version' => null,
            'signature_version' => null,
            'retry_blocked_reason' => 'protocol_retired',
        ] + self::delivery()));
        self::assertNull($archived->payloadVersion);
        self::assertNull($archived->signatureVersion);
        self::assertSame('protocol_retired', $archived->retryBlockedReason);
    }

    /**
     * Confirms v2 is preserved through both the event projection and nested
     * deliveries. A test request always schedules the current protocol.
     */
    public function testActiveVersionsAreReportedWithoutConversion(): void
    {
        $event = WebhookEvent::decode((object) ([
            'deliveries' => [(object) self::delivery()],
        ] + self::event()));
        self::assertSame('v2', $event->payload->payloadVersion);
        self::assertNotNull($event->deliveries);
        self::assertSame('v2', $event->deliveries[0]->signatureVersion);
        self::assertSame('v2', $event->deliveries[0]->payloadVersion);

        $sample = TestDelivery::decode((object) self::delivery());
        self::assertSame('v2', $sample->signatureVersion);
        self::assertSame('v2', $sample->payloadVersion);
    }

    /**
     * Supplies the required destination fields independently of the optional
     * payload_version key used by the positive and negative test cases.
     *
     * @return array<string, mixed>
     */
    private static function endpoint(): array
    {
        return [
            'id' => '27d06c8a-29af-4c1b-a36d-61881e84acbe',
            'name' => 'Example',
            'url' => 'https://receiver.example/notify',
            'events' => ['api.test'],
            'status' => 'active',
            'signing_algorithm' => 'hmac-sha256-v2',
        ];
    }

    /**
     * Supplies a recorded event without embedding its optional delivery history.
     * The nested payload identifies the format consumed by webhook receivers.
     *
     * @return array<string, mixed>
     */
    private static function event(): array
    {
        return [
            'id' => '14cf1dd8-5730-4009-b016-11afdeb2bf52',
            'type' => 'api.test',
            'status' => 'queued',
            'payload' => (object) ['payload_version' => 'v2'],
            'deliveries_count' => 1,
        ];
    }

    /**
     * Includes the attempt fields used in history alongside the endpoint ID
     * returned by the sample delivery operation. Each case overrides one value.
     *
     * @return array<string, mixed>
     */
    private static function delivery(): array
    {
        return [
            'id' => '14cf1dd8-5730-4009-b016-11afdeb2bf53',
            'status' => 'queued',
            'attempt' => 0,
            'endpoint' => null,
            'event' => null,
            'endpoint_id' => '27d06c8a-29af-4c1b-a36d-61881e84acbe',
            'payload_version' => 'v2',
            'signature_version' => 'v2',
            'retry_blocked_reason' => null,
        ];
    }
}
