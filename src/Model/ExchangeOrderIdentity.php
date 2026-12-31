<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies an order using its public reference and optional tracking code.
 *
 * A customer can use these references without the internal database ID.
 *
 * @see ExchangeOrderPaymentStatus
 * @see ExchangeOrderStatusSummary
 */
final readonly class ExchangeOrderIdentity extends Record
{
    public string $publicId;

    public ?string $trackingId;

    /**
     * Reads public_id as text even when the reference contains only digits.
     *
     * The tracking_id key must exist, with null representing an order for which the
     * response provides no tracking code.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->publicId = Value::text($raw->public_id ?? null);
        $this->trackingId = Value::nullable($raw, 'tracking_id', Value::text(...));
    }
}
