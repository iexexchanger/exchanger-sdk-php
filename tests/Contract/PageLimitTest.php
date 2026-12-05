<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Exchange\ReceiptPage;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Api\Webhooks\DeliveriesResult;
use IEXExchanger\Sdk\Api\Webhooks\EventsResult;
use PHPUnit\Framework\TestCase;
use SensitiveParameter;
use stdClass;

/**
 * Rejects malformed API pages before hydrating more items than the server permits.
 */
final class PageLimitTest extends TestCase
{
    /**
     * Accepts the final webhook event in a page and rejects an oversized list first.
     */
    public function testWebhookEventPageStopsAtOneHundredItems(): void
    {
        $metadata = self::metadata();
        $event = (object) [
            'id' => 'event-fixture',
            'type' => 'api.test',
            'status' => 'queued',
            'payload' => (object) [],
            'deliveries_count' => 0,
        ];
        $accepted = EventsResult::fromPayload((object) ['events' => array_fill(0, 100, $event)], $metadata);

        self::assertCount(100, $accepted->events);
        self::assertSame('event-fixture', $accepted->events[99]->id);
        self::assertOversizedPageRejected(
            static fn (#[SensitiveParameter] stdClass $payload, #[SensitiveParameter] ResponseMetadata $context): EventsResult => EventsResult::fromPayload($payload, $context),
            (object) ['events' => array_fill(0, 101, (object) ['private' => 'event-page-canary'])],
            $metadata,
            'event-page-canary',
        );
    }

    /**
     * Accepts the final webhook delivery in a page and rejects an oversized list first.
     */
    public function testWebhookDeliveryPageStopsAtOneHundredItems(): void
    {
        $metadata = self::metadata();
        $delivery = (object) ['id' => 'delivery-fixture', 'status' => 'pending', 'attempt' => 0];
        $accepted = DeliveriesResult::fromPayload((object) ['deliveries' => array_fill(0, 100, $delivery)], $metadata);

        self::assertCount(100, $accepted->deliveries);
        self::assertSame('delivery-fixture', $accepted->deliveries[99]->id);
        self::assertOversizedPageRejected(
            static fn (#[SensitiveParameter] stdClass $payload, #[SensitiveParameter] ResponseMetadata $context): DeliveriesResult => DeliveriesResult::fromPayload($payload, $context),
            (object) ['deliveries' => array_fill(0, 101, (object) ['private' => 'delivery-page-canary'])],
            $metadata,
            'delivery-page-canary',
        );
    }

    /**
     * Accepts the final order receipt in a page and rejects an oversized list first.
     */
    public function testReceiptPageStopsAtOneHundredItems(): void
    {
        $metadata = self::metadata();
        $accepted = ReceiptPage::fromPayload((object) ['receipts' => array_fill(0, 100, (object) ['id' => 7])], $metadata);

        self::assertCount(100, $accepted->receipts);
        self::assertSame(7, $accepted->receipts[99]->id);
        self::assertOversizedPageRejected(
            static fn (#[SensitiveParameter] stdClass $payload, #[SensitiveParameter] ResponseMetadata $context): ReceiptPage => ReceiptPage::fromPayload($payload, $context),
            (object) ['receipts' => array_fill(0, 101, (object) ['private' => 'receipt-page-canary'])],
            $metadata,
            'receipt-page-canary',
        );
    }

    /**
     * Keeps rejected page contents and response headers out of exception traces.
     *
     * @param callable(stdClass, ResponseMetadata): mixed $hydrate
     * @param stdClass $payload
     * @param ResponseMetadata $metadata
     * @param string $canary
     * @return void
     */
    private static function assertOversizedPageRejected(
        callable $hydrate,
        #[SensitiveParameter] stdClass $payload,
        #[SensitiveParameter] ResponseMetadata $metadata,
        #[SensitiveParameter] string $canary,
    ): void {
        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            try {
                $hydrate($payload, $metadata);
                self::fail('The oversized page must be rejected before item hydration.');
            } catch (ProtocolException $exception) {
                self::assertStringContainsString('page', $exception->getMessage());
                self::assertSame($metadata, $exception->metadata);
                $trace = print_r($exception->getTrace(), true);
                self::assertFalse(str_contains($trace, $canary), 'The rejected item appeared in the exception trace.');
                self::assertFalse(str_contains($trace, 'page-header-canary'), 'Response headers appeared in the exception trace.');
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Carries a diagnostic header whose value must not enter exception traces.
     *
     * @return ResponseMetadata
     */
    private static function metadata(): ResponseMetadata
    {
        return new ResponseMetadata(200, ['X-Private-Diagnostic' => ['page-header-canary']]);
    }
}
