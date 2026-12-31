<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes one side of a route with its payment system, network and display
 * precision.
 *
 * Equal currency codes can refer to different networks.
 *
 * @see ExchangeRoute
 * @see OrderCurrencies
 */
final readonly class CurrencySummary extends Record
{
    public ?int $id;

    public ?string $payment;

    public ?string $code;

    public ?string $designation;

    public ?string $smallCode;

    public ?string $network;

    public ?string $networkOut;

    public ?int $decimal;

    /**
     * Maps small_code and the decimal precision separately from the display designation
     * and payment name.
     *
     * The optional network_out field remains distinct from network even when only one of
     * them is supplied.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = isset($raw->id) ? Value::integer($raw->id) : null;
        $this->payment = isset($raw->payment) ? Value::text($raw->payment) : null;
        $this->code = isset($raw->code) ? Value::text($raw->code) : null;
        $this->designation = isset($raw->designation) ? Value::text($raw->designation) : null;
        $this->smallCode = isset($raw->small_code) ? Value::text($raw->small_code) : null;
        $this->network = isset($raw->network) ? Value::text($raw->network) : null;
        $this->networkOut = isset($raw->network_out) ? Value::text($raw->network_out) : null;
        $this->decimal = isset($raw->decimal) ? Value::integer($raw->decimal) : null;
    }
}
