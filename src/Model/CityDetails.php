<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Combines local exchange instructions with cash handover choices.
 *
 * Use the entry for the city selected by the customer.
 *
 * @see RouteAttributes
 */
final readonly class CityDetails extends Record
{
    public ?string $information;

    public ?CityHandoverConfiguration $handover;

    /**
     * Reads local information independently of the optional handover block.
     *
     * A supplied block is decoded as CityHandoverConfiguration so its methods and
     * offices retain their own structure.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->information = isset($raw->information) ? Value::text($raw->information) : null;
        $this->handover = isset($raw->handover) ? CityHandoverConfiguration::decode($raw->handover) : null;
    }
}
