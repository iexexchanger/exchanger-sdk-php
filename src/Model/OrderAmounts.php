<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Reports the agreed amounts and rate, including commission-adjusted amounts where
 * available.
 *
 * Preserve the decimal strings during reconciliation.
 *
 * @see Order
 */
final readonly class OrderAmounts extends Record
{
    public string $give;

    public string $receive;

    public ?string $rate;

    public ?string $giveWithCommission;

    public ?string $receiveWithCommission;

    /**
     * Checks give and receive as required strings before reading optional
     * commission-inclusive figures.
     *
     * An omitted give_with_commission or receive_with_commission stays null so the base
     * amount cannot be mistaken for an adjusted total.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->give = Value::amount($raw->give ?? null);
        $this->receive = Value::amount($raw->receive ?? null);
        $this->rate = isset($raw->rate) ? Value::text($raw->rate) : null;
        $this->giveWithCommission = isset($raw->give_with_commission) ? Value::text($raw->give_with_commission) : null;
        $this->receiveWithCommission = isset($raw->receive_with_commission) ? Value::text($raw->receive_with_commission) : null;
    }
}
