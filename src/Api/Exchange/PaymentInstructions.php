<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * Contains the latest payment-instruction state and its exact amount.
 *
 * The details object can contain checkout or requisites data. The preparation endpoint returns null details.
 */
final readonly class PaymentInstructions implements JsonSerializable
{
    /**
     * Stores the published payment state, optional instructions and deadlines.
     *
     * @param string $trackingId
     * @param string $status
     * @param string $mode
     * @param string|null $paymentExpiresAt
     * @param string $amount
     * @param string|null $currency
     * @param string|null $network
     * @param stdClass|null $details
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        #[SensitiveParameter] public string $trackingId,
        #[SensitiveParameter] public string $status,
        #[SensitiveParameter] public string $mode,
        #[SensitiveParameter] public ?string $paymentExpiresAt,
        #[SensitiveParameter] public string $amount,
        #[SensitiveParameter] public ?string $currency,
        #[SensitiveParameter] public ?string $network,
        #[SensitiveParameter] public ?stdClass $details,
        #[SensitiveParameter] public stdClass $wire,
    ) {
    }

    /**
     * Decodes the exchanger's result and validates the stable wire fields.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(#[SensitiveParameter] mixed $payload, #[SensitiveParameter] ResponseMetadata $metadata): self
    {
        $payload = ExchangePayload::object($payload, $metadata);
        $mode = ExchangePayload::string($payload->mode ?? null, 'mode', $metadata);
        if (!property_exists($payload, 'details')) {
            throw new ProtocolException('The payment instructions are missing their details field.', $metadata);
        }

        $details = ExchangePayload::optionalObject($payload->details, $metadata);
        if ($details !== null) {
            if ($mode === 'checkout') {
                ExchangePayload::string($details->checkout_url ?? null, 'checkout_url', $metadata);
            } elseif ($mode === 'requisites') {
                ExchangePayload::string($details->account ?? null, 'account', $metadata);
                ExchangePayload::list($details->fields ?? null, $metadata);
            } elseif ($mode === 'none') {
                throw new ProtocolException('Payment mode none cannot contain payment details.', $metadata);
            }
        }

        return new self(
            trackingId: ExchangePayload::string($payload->tracking_id ?? null, 'tracking_id', $metadata),
            status: ExchangePayload::string($payload->status ?? null, 'status', $metadata),
            mode: $mode,
            paymentExpiresAt: ExchangePayload::nullableString($payload->payment_expires_at ?? null, 'payment_expires_at', $metadata),
            amount: ExchangePayload::decimal($payload->amount ?? null, 'amount', $metadata),
            currency: ExchangePayload::nullableString($payload->currency ?? null, 'currency', $metadata),
            network: ExchangePayload::nullableString($payload->network ?? null, 'network', $metadata),
            details: $details,
            wire: $payload,
        );
    }

    /**
     * Reads the preparation acknowledgement and requires the documented empty details.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPreparationPayload(#[SensitiveParameter] mixed $payload, #[SensitiveParameter] ResponseMetadata $metadata): self
    {
        $instructions = self::fromPayload($payload, $metadata);
        if ($instructions->details !== null) {
            throw new ProtocolException('Payment preparation returned unexpected details.', $metadata);
        }

        return $instructions;
    }

    /**
     * Reports the payment mode without exposing a checkout URL, account details, or the raw response.
     *
     * Only documented modes are shown because the API can return future or malformed values.
     * Read the public properties explicitly when payment instructions must be displayed to a payer.
     *
     * @return array{trackingId: string, mode: string, hasDetails: bool}
     */
    public function __debugInfo(): array
    {
        return [
            'trackingId' => '[REDACTED]',
            'mode' => in_array($this->mode, ['checkout', 'requisites', 'none'], true) ? $this->mode : 'unknown',
            'hasDetails' => $this->details !== null,
        ];
    }

    /**
     * Uses the redacted diagnostic view for generic JSON serialization.
     *
     * @return array{trackingId: string, mode: string, hasDetails: bool}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
