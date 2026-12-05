<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Api\Account\ReviewCreateRequest;
use IEXExchanger\Sdk\Api\Exchange\CreateOrderRequest;
use IEXExchanger\Sdk\Api\Exchange\QuoteRequest;
use IEXExchanger\Sdk\Api\Partner\PartnerPayoutCreateRequest;
use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Verification\CardVerificationCreateRequest;
use IEXExchanger\Sdk\Api\Verification\IdentityVerificationCreateRequest;
use IEXExchanger\Sdk\Api\Verification\OrderVerificationSubmitRequest;
use IEXExchanger\Sdk\Api\Verification\UploadIntentCreateRequest;
use IEXExchanger\Sdk\Api\Verification\VerificationQuery;
use IEXExchanger\Sdk\Api\Webhooks\CreateRequest as WebhookCreateRequest;
use IEXExchanger\Sdk\Api\Webhooks\TestRequest as WebhookTestRequest;
use IEXExchanger\Sdk\Api\Webhooks\UpdateRequest as WebhookUpdateRequest;
use IEXExchanger\Sdk\Client;
use IEXExchanger\Sdk\Config;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * Keeps caller-supplied request values out of ordinary object diagnostics.
 */
final class RequestDtoDiagnosticsTest extends TestCase
{
    /**
     * Redacts callback tokens and arbitrary sample events without changing wire payloads.
     */
    public function testWebhookRequestsRedactRoutineDiagnostics(): void
    {
        $callback = 'https://receiver.example/hook?token=webhook-url-canary';
        $create = new WebhookCreateRequest('webhook-name-canary', $callback, ['api.test']);
        $update = new WebhookUpdateRequest(name: 'webhook-update-canary', url: $callback);
        $test = new WebhookTestRequest(payload: (object) ['private' => 'webhook-payload-canary']);

        self::assertDiagnosticsOmit($create, ['webhook-url-canary', 'webhook-name-canary']);
        self::assertDiagnosticsOmit($update, ['webhook-url-canary', 'webhook-update-canary']);
        self::assertDiagnosticsOmit($test, ['webhook-payload-canary']);

        self::assertSame($callback, $create->url);
        self::assertSame($callback, $create->toPayload()['url']);
        self::assertSame($callback, $update->toPayload()->url);
        $testPayload = $test->toPayload()->payload;
        self::assertInstanceOf(\stdClass::class, $testPayload);
        self::assertSame('webhook-payload-canary', $testPayload->private);
    }

    /**
     * Hides payment requisites, delivery addresses, and payout destinations.
     */
    public function testExchangeAndPayoutRequestsRedactRoutineDiagnostics(): void
    {
        $quote = new QuoteRequest(amount: '12.50', routeId: 7, promoCode: 'quote-promo-canary');
        $order = new CreateOrderRequest(
            quote: $quote,
            fromRequisite: 'order-source-canary',
            toRequisite: 'order-destination-canary',
            fieldsIn: ['customer' => 'order-field-canary'],
            handover: ['method' => 'courier', 'address' => 'courier-address-canary'],
        );
        $payout = new PartnerPayoutCreateRequest(4, 'payout-wallet-canary', '14.25');

        self::assertDiagnosticsOmit($quote, ['12.50', 'quote-promo-canary']);
        self::assertDiagnosticsOmit($order, [
            'order-source-canary', 'order-destination-canary', 'order-field-canary',
            'courier-address-canary', 'quote-promo-canary',
        ]);
        self::assertDiagnosticsOmit($payout, ['payout-wallet-canary', '14.25']);

        $orderJson = $order->toJson();
        self::assertStringContainsString('order-source-canary', $orderJson);
        self::assertStringContainsString('order-field-canary', $orderJson);
        self::assertStringContainsString('courier-address-canary', $orderJson);
        self::assertSame('payout-wallet-canary', $payout->toPayload()['wallet']);
        self::assertStringContainsString('quote-promo-canary', json_encode($quote->toPayload(), JSON_THROW_ON_ERROR));
    }

    /**
     * Hides identity values and document references, including nested submissions.
     */
    public function testVerificationRequestsRedactRoutineDiagnostics(): void
    {
        $identity = new IdentityVerificationCreateRequest(
            fields: ['name' => 'identity-field-canary'],
            fileIntentsByField: ['passport' => ['identity-file-canary']],
            fullName: 'identity-name-canary',
        );
        $card = new CardVerificationCreateRequest(
            'card-number-canary',
            'card-file-canary',
            orderId: 'card-order-canary',
        );
        $submission = new OrderVerificationSubmitRequest(identity: $identity, card: $card);
        $intent = new UploadIntentCreateRequest(
            purpose: 'identity_verification',
            resourceId: 'intent-resource-canary',
            fieldKey: 'intent-field-canary',
        );

        self::assertDiagnosticsOmit($identity, ['identity-field-canary', 'identity-file-canary', 'identity-name-canary']);
        self::assertDiagnosticsOmit($card, ['card-number-canary', 'card-file-canary', 'card-order-canary']);
        self::assertDiagnosticsOmit($submission, ['identity-field-canary', 'card-number-canary', 'card-file-canary']);
        self::assertDiagnosticsOmit($intent, ['intent-resource-canary', 'intent-field-canary']);

        self::assertSame('identity-name-canary', $identity->toPayload()->full_name);
        self::assertSame('card-number-canary', $card->toPayload()['card_number']);
        self::assertStringContainsString('identity-field-canary', json_encode($submission->toPayload(), JSON_THROW_ON_ERROR));
        self::assertSame('intent-resource-canary', $intent->toPayload()['resource_id']);
    }

    /**
     * Hides an order reference in diagnostics while keeping its exact query parameter.
     */
    public function testVerificationQueryRedactsOrderAndPreservesWireSelectors(): void
    {
        $query = new VerificationQuery(
            order: 'customer-order-query-canary',
            routeId: 12,
            incomePaymentSystem: 3,
            outcomePaymentSystem: 4,
        );

        self::assertDiagnosticsOmit($query, ['customer-order-query-canary']);
        self::assertSame([
            'order' => 'customer-order-query-canary',
            'route_id' => 12,
            'income_payment_system' => 3,
            'outcome_payment_system' => 4,
        ], $query->toQuery());
        self::assertSame(['order' => '73'], (new VerificationQuery(order: 73))->toQuery());
    }

    /**
     * Redacts query, quote, and upload-intent inputs in captured exception arguments.
     */
    public function testServiceTracesOmitCallerControlledInputObjects(): void
    {
        $client = new Client(new Config('https://example.test'));
        $calls = [
            ['customer-order-trace-canary', static fn () => $client->verification()->requirements(
                new VerificationQuery(order: 'customer-order-trace-canary'),
            )],
            ['quote-promo-trace-canary', static fn () => $client->exchange()->quote(
                new QuoteRequest('10', routeId: 1, promoCode: 'quote-promo-trace-canary'),
            )],
            ['intent-resource-trace-canary', static fn () => $client->verification()->createUploadIntent(
                new UploadIntentCreateRequest('identity_verification', resourceId: 'intent-resource-trace-canary'),
            )],
        ];

        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            foreach ($calls as [$privateValue, $send]) {
                try {
                    $send();
                    self::fail('A private API call without credentials must be rejected.');
                } catch (LogicException $exception) {
                    $trace = var_export($exception->getTrace(), true);
                    self::assertFalse(str_contains($trace, $privateValue), 'A request value appeared in exception arguments.');
                }
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Applies the existing debug redaction to generic JSON serialization too.
     */
    public function testOptionsAndReviewsRedactRoutineJsonDiagnostics(): void
    {
        $options = new RequestOptions(
            idempotencyKey: 'idem-key-canary-123',
            correlationId: 'trace-id-canary-123',
        );
        $review = new ReviewCreateRequest('review-name-canary', 'review-text-canary', orderId: 'review-order-canary');

        self::assertDiagnosticsOmit($options, ['idem-key-canary-123', 'trace-id-canary-123']);
        self::assertDiagnosticsOmit($review, ['review-name-canary', 'review-text-canary', 'review-order-canary']);
        self::assertSame('idem-key-canary-123', $options->idempotencyKey);
        self::assertSame('trace-id-canary-123', $options->correlationId);
        self::assertSame('review-text-canary', $review->toPayload()['text']);
    }

    /**
     * Makes the limits of redacted diagnostics explicit for public DTO fields.
     */
    public function testExplicitObjectExportsStillExposePublicRequestFields(): void
    {
        $request = new WebhookCreateRequest(
            'Example',
            'https://receiver.example/hook?token=explicit-export-canary',
            ['api.test'],
        );

        self::assertStringContainsString('explicit-export-canary', var_export($request, true));
        self::assertStringContainsString('explicit-export-canary', serialize($request));
    }

    /**
     * Hides payment input in validation traces when PHP captures arguments.
     */
    public function testValidationTraceOmitsSensitiveRequestArguments(): void
    {
        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            try {
                new QuoteRequest(amount: 'invalid-amount-canary', promoCode: 'promo-trace-canary');
                self::fail('An invalid quote amount must be rejected.');
            } catch (InvalidArgumentException $exception) {
                $trace = print_r($exception->getTrace(), true);
                self::assertFalse(str_contains($trace, 'invalid-amount-canary'));
                self::assertFalse(str_contains($trace, 'promo-trace-canary'));
            }

            try {
                new CreateOrderRequest(
                    quote: new QuoteRequest('10', routeId: 7),
                    fromRequisite: 'source-trace-canary',
                    outcomeAmount: 'invalid-order-amount-canary',
                );
                self::fail('An invalid order amount must be rejected.');
            } catch (InvalidArgumentException $exception) {
                $trace = print_r($exception->getTrace(), true);
                self::assertFalse(str_contains($trace, 'source-trace-canary'));
                self::assertFalse(str_contains($trace, 'invalid-order-amount-canary'));
            }

            try {
                new RequestOptions(correlationId: 'invalid trace-id-canary');
                self::fail('An invalid correlation ID must be rejected.');
            } catch (InvalidArgumentException $exception) {
                self::assertFalse(str_contains(print_r($exception->getTrace(), true), 'trace-id-canary'));
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Checks print_r, var_dump, and json_encode without exposing test values on failure.
     *
     * @param object $request
     * @param list<string> $privateValues
     * @return void
     */
    private static function assertDiagnosticsOmit(object $request, array $privateValues): void
    {
        ob_start();
        var_dump($request);
        $dump = (string) ob_get_clean();
        $diagnostics = [print_r($request, true), $dump, json_encode($request, JSON_THROW_ON_ERROR)];

        foreach ($diagnostics as $diagnostic) {
            foreach ($privateValues as $value) {
                self::assertFalse(str_contains($diagnostic, $value), 'A private request value appeared in routine diagnostics.');
            }
        }
    }
}
