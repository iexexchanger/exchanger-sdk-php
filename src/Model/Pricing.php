<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Binds a calculated quote to the route snapshot used to produce it.
 *
 * Carry that snapshot forward with the same pricing inputs when preparing an order.
 *
 * @see \IEXExchanger\Sdk\Resources\Exchange::quote()
 */
final readonly class Pricing extends Record
{
    public ExchangeQuote $quote;

    public RouteSnapshot $snapshot;

    /**
     * Decodes the ExchangeQuote and RouteSnapshot supplied together by the pricing
     * operation.
     *
     * The snapshot is required so the quoted terms retain the associated route revision
     * and expiry information.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->quote = ExchangeQuote::decode($raw->quote ?? null);
        $this->snapshot = RouteSnapshot::decode($raw->snapshot ?? null);
        Value::sameId($this->quote->route->id, $this->snapshot->routeId);
    }
}
