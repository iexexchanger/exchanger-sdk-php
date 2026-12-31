<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Shows whether a promotion affected the quote.
 *
 * Compare the base receive amount with the final customer amount to explain the
 * adjustment.
 *
 * @see ExchangeQuote
 */
final readonly class ExchangeQuotePromo extends Record
{
    public ?bool $applied;

    public ?string $baseReceiveAmount;

    /**
     * Maps base_receive_amount to a nullable string without applying arithmetic to the
     * final quote.
     *
     * The applied flag stays null when omitted, preserving the difference between an
     * unreported promotion and an explicit negative decision.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->applied = isset($raw->applied) ? Value::flag($raw->applied) : null;
        $this->baseReceiveAmount = isset($raw->base_receive_amount) ? Value::text($raw->base_receive_amount) : null;
    }
}
