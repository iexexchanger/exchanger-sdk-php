<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Lists the permitted charges and the selection mode for this quote.
 *
 * The server prices the selected options during calculation.
 *
 * @see ExchangeQuote
 * @see RateRules
 */
final readonly class ExchangeSelectorFees extends Record
{
    /** @var 'single'|'multi' */
    public string $mode;

    /**
     * @var list<FeeOption>
     */
    public array $options;

    /**
     * Reads the quote's selection mode and decodes every option as a FeeOption.
     *
     * The options key must contain a list even when the server offers no choices for
     * that mode.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->mode = Value::choice($raw->mode ?? null, ['single', 'multi']);
        $this->options = Value::items($raw->options ?? null, FeeOption::decode(...));
    }
}
