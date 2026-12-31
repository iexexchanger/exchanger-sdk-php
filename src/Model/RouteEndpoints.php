<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies where to request a quote, run preflight and submit an order.
 *
 * The amount side indicates which currency the customer enters.
 *
 * @see ExchangeRouteDetail
 */
final readonly class RouteEndpoints extends Record
{
    public ?string $quoteEndpoint;

    public ?string $preflightEndpoint;

    public ?string $orderEndpoint;

    public ?string $amountSide;

    /**
     * @var list<string>|null
     */
    public ?array $currencyFields;

    /**
     * Collects the optional quote, preflight and order addresses without deriving one
     * from another.
     *
     * The currency_fields list preserves each field name alongside amount_side to
     * identify the relevant request inputs.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->quoteEndpoint = isset($raw->quote_endpoint) ? Value::text($raw->quote_endpoint) : null;
        $this->preflightEndpoint = isset($raw->preflight_endpoint) ? Value::text($raw->preflight_endpoint) : null;
        $this->orderEndpoint = isset($raw->order_endpoint) ? Value::text($raw->order_endpoint) : null;
        $this->amountSide = isset($raw->amount_side) ? Value::text($raw->amount_side) : null;
        $this->currencyFields = isset($raw->currency_fields) ? Value::items($raw->currency_fields, Value::text(...)) : null;
    }
}
