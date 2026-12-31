<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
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

    public ?string $source;

    public ?string $selected;

    /**
     * @var array<array-key, stdClass>|null
     */
    public ?array $modes;

    public ?string $note;

    /**
     * Reads available independently of the optional source, display and value strings.
     *
     * When modes are included, their original keys identify the corresponding rate
     * objects without relying on list order.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->display = isset($raw->display) ? Value::text($raw->display) : null;
        $this->value = isset($raw->value) ? Value::text($raw->value) : null;
        $this->available = isset($raw->available) ? Value::flag($raw->available) : null;
        $this->source = isset($raw->source) ? Value::text($raw->source) : null;
        $this->selected = isset($raw->selected) ? Value::text($raw->selected) : null;
        $this->modes = isset($raw->modes) ? Value::entries($raw->modes, Value::object(...)) : null;
        $this->note = isset($raw->note) ? Value::text($raw->note) : null;
    }
}
