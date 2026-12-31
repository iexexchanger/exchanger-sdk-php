<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies one directed exchange between two payment systems.
 *
 * Check availability and limits before allowing the customer to select it.
 *
 * @see ExchangeQuote
 * @see ExchangeRouteDetail
 * @see OperationContract
 * @see \IEXExchanger\Sdk\Resources\Catalog::route()
 */
final readonly class ExchangeRoute extends Record
{
    public int $id;

    public int $status;

    public bool $isEnabled;

    public ?string $name;

    public ?CurrencySummary $from;

    public ?CurrencySummary $to;

    public ?ExchangeRouteLimits $limits;

    public ?ExchangeRouteRate $rate;

    public ?stdClass $features;

    /**
     * @var array<array-key, int>|null
     */
    public ?array $sorting;

    public ?stdClass $timestamps;

    /**
     * Validates the integer route ID and status separately from the is_enabled boolean.
     *
     * Optional from and to objects become CurrencySummary instances, preserving the
     * original direction of the pair.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->status = Value::integer($raw->status ?? null);
        $this->isEnabled = Value::flag($raw->is_enabled ?? null);
        $this->name = isset($raw->name) ? Value::text($raw->name) : null;
        $this->from = isset($raw->from) ? CurrencySummary::decode($raw->from) : null;
        $this->to = isset($raw->to) ? CurrencySummary::decode($raw->to) : null;
        $this->limits = isset($raw->limits) ? ExchangeRouteLimits::decode($raw->limits) : null;
        $this->rate = isset($raw->rate) ? ExchangeRouteRate::decode($raw->rate) : null;
        $this->features = isset($raw->features) ? Value::object($raw->features) : null;
        $this->sorting = isset($raw->sorting) ? Value::entries($raw->sorting, Value::integer(...)) : null;
        $this->timestamps = isset($raw->timestamps) ? Value::object($raw->timestamps) : null;
    }
}
