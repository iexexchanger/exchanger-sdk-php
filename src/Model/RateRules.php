<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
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
    public ?string $description;

    public ExchangeSelectorFees $selectorFees;

    /**
     * Reads the optional explanation of the route's pricing choices
     * separately from the list of fee identifiers accepted by a quote.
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
        $this->description = isset($raw->description) ? Value::text($raw->description) : null;
        $this->selectorFees = ExchangeSelectorFees::decode($raw->selector_fees ?? null);
    }
}
