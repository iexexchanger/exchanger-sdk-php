<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Captures the cash collection or delivery arrangement chosen for an existing order.
 *
 * The saved location can differ from today's office catalog.
 *
 * @see Order
 */
final readonly class CashHandoverSnapshot extends Record
{
    public int $version;

    public string $method;

    public int $directionCityId;

    public int $cityId;

    public ?int $officeId;

    public ?string $officeName;

    public ?string $address;

    /**
     * Keeps the version and selected method with both the city ID and the
     * direction-specific city ID.
     *
     * The office ID, office name and address keys must be present even when the chosen
     * method leaves their values null.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->version = Value::integer($raw->version ?? null);
        $this->method = Value::text($raw->method ?? null);
        $this->directionCityId = Value::integer($raw->direction_city_id ?? null);
        $this->cityId = Value::integer($raw->city_id ?? null);
        $this->officeId = Value::nullable($raw, 'office_id', Value::integer(...));
        $this->officeName = Value::nullable($raw, 'office_name', Value::text(...));
        $this->address = Value::nullable($raw, 'address', Value::text(...));
    }
}
