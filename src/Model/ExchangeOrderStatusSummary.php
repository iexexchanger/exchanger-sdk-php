<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Captures the latest public status and its update time for lightweight polling.
 *
 * Fetch the full order when more context is needed.
 *
 * @see \IEXExchanger\Sdk\Resources\Orders::summary()
 */
final readonly class ExchangeOrderStatusSummary extends Record
{
    public ExchangeOrderIdentity $order;

    public OrderState $status;

    public ?string $updatedAt;

    /**
     * Combines the compact ExchangeOrderIdentity with a fully decoded OrderState.
     *
     * The updated_at key is required even when no timestamp is available, keeping an
     * undated status distinct from an incomplete summary.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->order = ExchangeOrderIdentity::decode($raw->order ?? null);
        $this->status = OrderState::decode($raw->status ?? null);
        $this->updatedAt = Value::nullable($raw, 'updated_at', Value::text(...));
    }
}
