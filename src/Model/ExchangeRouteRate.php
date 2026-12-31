<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\RateModes;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the rate advertised for a direction. A missing course can mean
 * that pricing depends on a city selection. The default mode applies when
 * the customer leaves the choice to the route.
 *
 * @see ExchangeRoute
 */
final readonly class ExchangeRouteRate extends Record
{
    public bool $selectable;

    /** @var 'fixed'|'floating' */
    public string $default;

    public ?string $course;

    /**
     * @var array{}|array{fixed:RouteRateMode, floating:RouteRateMode}
     */
    public array $modes;

    /**
     * Requires a complete catalog rate, including a nullable course. Only
     * selectable routes can supply a pair of fees for the two pricing modes.
     *
     * @param stdClass $raw
     * @throws ProtocolException If the flags or named rate choices are inconsistent.
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        RateModes::checkFields($raw, 'selectable', 'default', 'course', 'modes');
        $this->selectable = Value::flag($raw->selectable ?? null);
        $this->default = RateModes::name($raw->default ?? null);
        $this->course = Value::nullable($raw, 'course', Value::text(...));
        $this->modes = RateModes::decode($raw->modes ?? null, RouteRateMode::decode(...), $this->selectable);
    }
}
