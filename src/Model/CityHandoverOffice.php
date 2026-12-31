<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies a cash collection point.
 *
 * Submit its ID and show the supplied name and address to the customer.
 *
 * @see CityHandoverConfiguration
 */
final readonly class CityHandoverOffice extends Record
{
    public int $id;

    public string $name;

    public string $address;

    /**
     * Checks that the collection point has an integer ID and separate name and address
     * strings.
     *
     * The address is read directly from the office record so a display name never
     * substitutes for a missing location.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->address = Value::text($raw->address ?? null);
    }
}
