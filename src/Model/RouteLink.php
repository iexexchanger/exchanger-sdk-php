<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Connects a currency to the route serving one direction.
 *
 * The containing list determines whether the currency is the source or the
 * destination.
 *
 * @see PaymentSystemRoutes
 */
final readonly class RouteLink extends Record
{
    public ?int $routeId;

    public ?int $currencyId;

    /**
     * Decodes route_id and currency_id independently within one directional catalog
     * entry.
     *
     * A missing identifier remains null because the surrounding list establishes
     * direction without supplying either numeric ID.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->routeId = isset($raw->route_id) ? Value::integer($raw->route_id) : null;
        $this->currencyId = isset($raw->currency_id) ? Value::integer($raw->currency_id) : null;
    }
}
