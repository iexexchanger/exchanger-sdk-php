<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the sending and receiving currencies of an existing order.
 *
 * Interpret the recorded amounts in this direction.
 *
 * @see Order
 */
final readonly class OrderCurrencies extends Record
{
    public ?CurrencySummary $from;

    public ?CurrencySummary $to;

    /**
     * Decodes each supplied from and to object using CurrencySummary.
     *
     * Each side can be absent independently, allowing partial currency details without
     * reversing or duplicating the known side.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->from = isset($raw->from) ? CurrencySummary::decode($raw->from) : null;
        $this->to = isset($raw->to) ? CurrencySummary::decode($raw->to) : null;
    }
}
