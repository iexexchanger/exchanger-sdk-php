<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Reports the calculated price for one direction and amount.
 *
 * Use the final amounts for customer confirmation and retain the accompanying route
 * snapshot. Available fees are listed in selectorFees. The adjustments section
 * records the options applied to this quote.
 *
 * @see ExchangeOrderPreflight
 * @see Pricing
 */
final readonly class ExchangeQuote extends Record
{
    public ExchangeSelectorFees $selectorFees;

    public ExchangeRoute $route;

    public AmountPair $amounts;

    /**
     * @var list<stdClass>|null
     */
    public ?array $components;

    public ExchangeQuoteRate $rate;

    public ?ExchangeQuoteBaseRate $baseRate;

    public ?ExchangeQuoteAdjustments $adjustments;

    public ?ExchangeQuotePromo $promo;

    /**
     * Requires a resolved route, both amounts, the effective rate and the
     * fee catalog, even when the catalog contains no options.
     *
     * The optional base_rate is decoded independently so its absence cannot erase the
     * price actually quoted to the customer.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->selectorFees = ExchangeSelectorFees::decode($raw->selector_fees ?? null);
        $this->route = ExchangeRoute::decode($raw->route ?? null);
        $this->amounts = AmountPair::decode($raw->amounts ?? null);
        $this->components = isset($raw->components) ? Value::items($raw->components, Value::object(...)) : null;
        $this->rate = ExchangeQuoteRate::decode($raw->rate ?? null);
        $this->baseRate = isset($raw->base_rate) ? ExchangeQuoteBaseRate::decode($raw->base_rate) : null;
        $this->adjustments = isset($raw->adjustments) ? ExchangeQuoteAdjustments::decode($raw->adjustments) : null;
        $this->promo = isset($raw->promo) ? ExchangeQuotePromo::decode($raw->promo) : null;
    }
}
