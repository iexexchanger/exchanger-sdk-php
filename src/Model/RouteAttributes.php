<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Contains settings for the selected operation, including any location-specific
 * instructions.
 *
 * Resolve the customer's city before showing handover choices.
 *
 * @see RouteOperation
 */
final readonly class RouteAttributes extends Record
{
    /**
     * @var array<array-key, CityDetails>|null
     */
    public ?array $cityDetail;

    /**
     * Maps each city_detail entry to CityDetails while retaining the installation's
     * lookup keys.
     *
     * An absent map leaves city details unspecified without inventing a default
     * location.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->cityDetail = isset($raw->city_detail) ? Value::entries($raw->city_detail, CityDetails::decode(...)) : null;
    }
}
