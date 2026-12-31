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

    public ?string $value;

    /** @var 'calculation'|null */
    public ?string $source;

    /** @var 'fixed'|'floating'|null */
    public ?string $selected;

    /**
     * @var array{}|array{fixed:QuoteRateMode, floating:QuoteRateMode}
     */
    public array $modes;

    /**
     * Retains the exact price when supplied. The display label may contain
     * additional text and cannot be used to reconstruct a missing value.
     *
     * Each price belongs to the key that identifies its mode. An empty map
     * preserves a calculation for a direction without selectable pricing.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->display = property_exists($raw, 'display') ? Value::text($raw->display) : null;
        $this->value = property_exists($raw, 'value') ? Value::text($raw->value) : null;
        $this->source = property_exists($raw, 'source') ? Value::choice($raw->source, ['calculation']) : null;
        $this->selected = isset($raw->selected) ? RateModes::name($raw->selected) : null;
        $this->modes = RateModes::decode($raw->modes ?? null, QuoteRateMode::decode(...));
    }
}
