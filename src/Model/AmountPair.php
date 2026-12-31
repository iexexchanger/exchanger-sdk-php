<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Preserves the give and receive amounts as decimal strings.
 *
 * Their units follow the direction of the selected route.
 *
 * @see ExchangeQuote
 * @see ReviewOrder
 */
final readonly class AmountPair extends Record
{
    public string $give;

    public string $receive;

    /**
     * Requires both give and receive to arrive as strings in the same quote.
     *
     * Rejecting JSON numbers keeps trailing zeros and long fractional parts intact on
     * each side.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->give = Value::amount($raw->give ?? null);
        $this->receive = Value::amount($raw->receive ?? null);
    }
}
