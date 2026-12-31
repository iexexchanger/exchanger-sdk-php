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
 * Describes the underlying rate when it is available.
 *
 * A route can withhold its base price while still providing a usable final quote.
 *
 * @see ExchangeQuote
 */
final readonly class ExchangeQuoteBaseRate extends Record
{
    public ?string $display;

    public ?string $value;

    public ?bool $available;

    /** @var 'direction'|null */
    public ?string $source;

    /** @var 'fixed'|'floating'|null */
    public ?string $selected;

    /**
     * @var array{}|array{fixed:QuoteRateMode, floating:QuoteRateMode}
     */
    public array $modes;

    public ?string $note;

    /**
     * Reads available independently of the optional source, display and value strings.
     *
     * An unavailable base price still carries an empty mode map. The selected
     * mode may reflect the customer’s choice for the effective quote.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->display = isset($raw->display) ? Value::text($raw->display) : null;
        $this->value = isset($raw->value) ? Value::text($raw->value) : null;
        $this->available = property_exists($raw, 'available') ? Value::flag($raw->available) : null;
        $this->source = property_exists($raw, 'source') ? Value::choice($raw->source, ['direction']) : null;
        $this->selected = isset($raw->selected) ? RateModes::name($raw->selected) : null;
        $this->modes = RateModes::decode($raw->modes ?? null, QuoteRateMode::decode(...));
        $this->note = property_exists($raw, 'note') ? Value::text($raw->note) : null;
    }
}
