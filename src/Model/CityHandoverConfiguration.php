<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the delivery methods and offices available in a city.
 *
 * Offer only methods the installation explicitly enables.
 *
 * @see CityDetails
 */
final readonly class CityHandoverConfiguration extends Record
{
    public bool $enabled;

    /**
     * @var list<string>
     */
    public array $methods;

    public ?string $courierDescription;

    /**
     * @var list<CityHandoverOffice>
     */
    public array $offices;

    /**
     * Validates the enabled decision and the complete list of method codes.
     *
     * Each office becomes a CityHandoverOffice, while courier_description may be absent
     * even when office information is available.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->enabled = Value::flag($raw->enabled ?? null);
        $this->methods = Value::items($raw->methods ?? null, Value::text(...));
        $this->courierDescription = isset($raw->courier_description) ? Value::text($raw->courier_description) : null;
        $this->offices = Value::items($raw->offices ?? null, CityHandoverOffice::decode(...));
    }
}
