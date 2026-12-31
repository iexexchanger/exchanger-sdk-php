<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Specifies how charges can be selected during pricing.
 *
 * Use the option identifiers published for this route to construct the quote.
 *
 * @see OperationRules
 */
final readonly class RateRules extends Record
{
    public ExchangeSelectorFees $selectorFees;

    /**
     * Extracts selector_fees from the route's pricing rules through the
     * ExchangeSelectorFees decoder.
     *
     * The fee selection object must be present even when the route offers no optional
     * charges.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->selectorFees = ExchangeSelectorFees::decode($raw->selector_fees ?? null);
    }
}
