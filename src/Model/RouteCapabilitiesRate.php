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
 * Provides the fee selection rules attached to the current pricing mode.
 *
 * Refresh the available options when the route changes.
 *
 * @see RouteCapabilities
 */
final readonly class RouteCapabilitiesRate extends Record
{
    public ?bool $selectable;

    /** @var 'fixed'|'floating'|null */
    public ?string $default;

    public ?string $description;

    /**
     * @var array{}|array{fixed:RouteRateMode, floating:RouteRateMode}|null
     */
    public ?array $modes;

    public FeeSelection $selectorFees;

    /**
     * Reads the optional description and pricing choices alongside the
     * required fee catalog. An omitted mode map stays distinct from an empty one.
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
        $this->selectable = property_exists($raw, 'selectable') ? Value::flag($raw->selectable) : null;
        $this->default = property_exists($raw, 'default') ? RateModes::name($raw->default) : null;
        $this->description = isset($raw->description) ? Value::text($raw->description) : null;
        $this->modes = property_exists($raw, 'modes')
            ? RateModes::decode($raw->modes, RouteRateMode::decode(...), $this->selectable)
            : null;
        $this->selectorFees = FeeSelection::decode($raw->selector_fees ?? null);
    }
}
