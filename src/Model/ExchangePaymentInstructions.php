<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the destination, amount and deadline for the customer's payment.
 *
 * Reach this information only through an authorized order view.
 *
 * @see \IEXExchanger\Sdk\Resources\Payments::instructions()
 * @see \IEXExchanger\Sdk\Resources\Payments::prepare()
 */
final readonly class ExchangePaymentInstructions extends Record
{
    public string $trackingId;

    public string $status;

    public string $mode;

    public ?string $paymentExpiresAt;

    public string $amount;

    public ?string $currency;

    public ?string $network;

    public ?PaymentDetails $details;

    /**
     * Checks the preparation response before a separate instruction read.
     * The preparation endpoint never discloses payment details.
     *
     * @param mixed $value Preparation acknowledgement from the payment provider.
     * @return self Validated state with no customer payment destination attached.
     *
     * @throws ProtocolException When the server returns instructions prematurely.
     */
    public static function prepared(#[SensitiveParameter] mixed $value): self
    {
        $instructions = self::decode($value);
        if ($instructions->details !== null) {
            throw new ProtocolException('Unexpected payment details during preparation.');
        }

        return $instructions;
    }

    /**
     * Reads the tracking code, status, mode and amount as strings before interpreting
     * the optional payment destination.
     *
     * The details key accepts either an explicit null or a PaymentDetails object,
     * allowing modes with different payment information.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->trackingId = Value::text($raw->tracking_id ?? null);
        $this->status = Value::text($raw->status ?? null);
        $this->mode = Value::text($raw->mode ?? null);
        $this->paymentExpiresAt = Value::nullable($raw, 'payment_expires_at', Value::text(...));
        $this->amount = Value::amount($raw->amount ?? null);
        $this->currency = Value::nullable($raw, 'currency', Value::text(...));
        $this->network = Value::nullable($raw, 'network', Value::text(...));
        $this->details = Value::nullable($raw, 'details', PaymentDetails::decode(...));
    }
}
