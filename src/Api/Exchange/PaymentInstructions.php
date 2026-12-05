<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use SensitiveParameter;
use stdClass;

/**
 * Contains the latest payment-instruction state and its exact amount.
 *
 * The details object can contain checkout or requisites data. The preparation endpoint returns null details.
 */
final readonly class PaymentInstructions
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
        public string $trackingId,
        public string $status,
        public string $mode,
        public ?string $paymentExpiresAt,
        public string $amount,
        public ?string $currency,
        public ?string $network,
        public ?stdClass $details,
        public stdClass $wire,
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
}
