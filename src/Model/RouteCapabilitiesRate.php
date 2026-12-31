<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Provides the fee selection rules attached to the current pricing mode.
 *
 * Refresh the available options when the route changes.
 *
 * @see RouteCapabilities
 */
final readonly class RouteCapabilitiesRate extends Record
{
    public FeeSelection $selectorFees;

    /**
     * Builds a FeeSelection from the selector_fees section embedded in the route
     * capabilities.
     *
     * A missing selection object fails decoding so the caller cannot mistake incomplete
     * rate information for an empty fee list.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->selectorFees = FeeSelection::decode($raw->selector_fees ?? null);
    }
}
