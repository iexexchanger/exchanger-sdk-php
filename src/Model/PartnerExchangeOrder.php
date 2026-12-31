<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Links a referral reward to the originating order and its exchange amounts.
 *
 * The order's public reference can be used for reconciliation.
 *
 * @see PartnerExchange
 */
final readonly class PartnerExchangeOrder extends Record
{
    public int $id;

    public string $publicId;

    public int $statusId;

    public string $amountIn;

    public string $amountOut;

    public ?string $rate;

    /**
     * Keeps the public_id string separate from the internal order and status
     * identifiers.
     *
     * Both amount_in and amount_out are required even if the server leaves the exchange
     * rate null.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->publicId = Value::text($raw->public_id ?? null);
        $this->statusId = Value::integer($raw->status_id ?? null);
        $this->amountIn = Value::text($raw->amount_in ?? null);
        $this->amountOut = Value::text($raw->amount_out ?? null);
        $this->rate = Value::nullable($raw, 'rate', Value::text(...));
    }
}
