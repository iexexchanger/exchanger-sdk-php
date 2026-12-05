<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Exchange\FieldUpload;
use IEXExchanger\Sdk\Api\Exchange\PaymentInstructions;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use PHPUnit\Framework\TestCase;

/**
 * Keeps payment and attachment response values out of ordinary object diagnostics.
 */
final class ResponseDtoDiagnosticsTest extends TestCase
{
    /**
     * Redacts checkout and requisites data while preserving explicit access to the server response.
     */
    public function testPaymentInstructionsRedactRoutineDiagnostics(): void
    {
        $metadata = new ResponseMetadata(200, []);
        $checkoutUrl = 'https://pay.example/checkout?token=payment-url-canary';
        $checkout = PaymentInstructions::fromPayload((object) [
            'tracking_id' => 'payment-tracking-canary',
            'status' => 'ready',
            'mode' => 'checkout',
            'payment_expires_at' => null,
            'amount' => '123.45',
            'currency' => 'USD',
            'network' => null,
            'details' => (object) ['checkout_url' => $checkoutUrl],
            'future' => 'payment-wire-canary',
        ], $metadata);

        self::assertDiagnosticsOmit($checkout, [
            'payment-tracking-canary', 'payment-url-canary', 'payment-wire-canary', '123.45',
        ]);
        self::assertSame('checkout', $checkout->__debugInfo()['mode']);
        self::assertSame($checkoutUrl, $checkout->details?->checkout_url);
        self::assertSame('payment-wire-canary', $checkout->wire->future);

        $requisites = PaymentInstructions::fromPayload((object) [
            'tracking_id' => 'payment-requisites-tracking-canary',
            'status' => 'ready',
            'mode' => 'requisites',
            'amount' => '10.00',
            'details' => (object) ['account' => 'payment-account-canary', 'fields' => []],
        ], $metadata);

        self::assertDiagnosticsOmit($requisites, ['payment-requisites-tracking-canary', 'payment-account-canary', '10.00']);
        self::assertSame('payment-account-canary', $requisites->details?->account);
    }

    /**
     * Redacts the one-time attachment token and extensible response fields.
     */
    public function testFieldUploadRedactsRoutineDiagnostics(): void
    {
        $upload = FieldUpload::fromPayload((object) [
            'token' => 'field-token-canary',
            'public_id' => 'field-public-id-canary',
            'name' => 'field-filename-canary.png',
            'extension' => 'png',
            'mime_type' => 'image/png',
            'size_bytes' => 23,
            'expires_at' => 'field-expiry-canary',
            'future' => 'field-wire-canary',
        ], new ResponseMetadata(200, []));

        self::assertDiagnosticsOmit($upload, [
            'field-token-canary', 'field-public-id-canary', 'field-filename-canary',
            'field-expiry-canary', 'field-wire-canary',
        ]);
        self::assertSame(23, $upload->__debugInfo()['sizeBytes']);
        self::assertSame('field-token-canary', $upload->token);
        self::assertSame('field-wire-canary', $upload->wire->future);
    }

    /**
     * Hides upload tokens in validation traces when PHP captures exception arguments.
     */
    public function testMalformedFieldUploadDoesNotExposeTokenInExceptionTrace(): void
    {
        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            try {
                FieldUpload::fromPayload((object) [
                    'token' => 'field-trace-token-canary',
                    'public_id' => 'example',
                    'name' => 'example.png',
                    'extension' => 'png',
                    'mime_type' => 'image/png',
                    'size_bytes' => 'invalid',
                    'expires_at' => 'later',
                ], new ResponseMetadata(200, ['X-Private-Diagnostic' => ['field-trace-header-canary']]));
                self::fail('Malformed field upload metadata must be rejected.');
            } catch (ProtocolException $exception) {
                $trace = print_r($exception->getTrace(), true);
                self::assertFalse(str_contains($trace, 'field-trace-token-canary'));
                self::assertFalse(str_contains($trace, 'field-trace-header-canary'));
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Documents that explicit exports of public response fields remain caller-controlled.
     */
    public function testExplicitExportsPreservePublicFields(): void
    {
        $upload = new FieldUpload(
            'explicit-field-token-canary',
            'id',
            'name.txt',
            'txt',
            'text/plain',
            1,
            'later',
            (object) ['token' => 'explicit-field-token-canary'],
        );

        self::assertStringContainsString('explicit-field-token-canary', var_export($upload, true));
        self::assertStringContainsString('explicit-field-token-canary', serialize($upload));
    }

    /**
     * Checks print_r, var_dump, and generic JSON without showing private values on failure.
     *
     * @param object $value
     * @param list<string> $privateValues
     * @return void
     */
    private static function assertDiagnosticsOmit(object $value, array $privateValues): void
    {
        ob_start();
        var_dump($value);
        $dump = (string) ob_get_clean();

        foreach ([print_r($value, true), $dump, json_encode($value, JSON_THROW_ON_ERROR)] as $diagnostic) {
            foreach ($privateValues as $privateValue) {
                self::assertFalse(str_contains($diagnostic, $privateValue), 'Private response data appeared in routine diagnostics.');
            }
        }
    }
}
