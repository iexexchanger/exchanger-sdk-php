<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the effective rate used for this calculation.
 *
 * Display text can be localized, while the numeric value retains its decimal
 * spelling.
 *
 * @see ExchangeQuote
 */
final readonly class ExchangeQuoteRate extends Record
{
    public ?string $display;

    public string $value;

    public ?string $source;

    public ?string $selected;

    /**
     * @var array<array-key, stdClass>|null
     */
    public ?array $modes;

    /**
     * Requires the effective value as a string even when a formatted display value is
     * available.
     *
     * The selected mode and the keyed set of mode objects are retained independently so
     * the response can expose either detail.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->display = isset($raw->display) ? Value::text($raw->display) : null;
        $this->value = Value::text($raw->value ?? null);
        $this->source = isset($raw->source) ? Value::text($raw->source) : null;
        $this->selected = isset($raw->selected) ? Value::text($raw->selected) : null;
        $this->modes = isset($raw->modes) ? Value::entries($raw->modes, Value::object(...)) : null;
    }
}
