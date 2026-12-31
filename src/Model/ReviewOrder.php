<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the exchange associated with customer feedback.
 *
 * This summary carries only the order references and amount information needed by
 * the review.
 *
 * @see Review
 */
final readonly class ReviewOrder extends Record
{
    public int $id;

    public string $publicId;

    public ?string $trackingId;

    public AmountPair $amounts;

    /**
     * Extracts both the internal order number and the public_id string from the review's
     * order section.
     *
     * The required amounts object supplies both exchange sides even when tracking_id is
     * unavailable.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->publicId = Value::text($raw->public_id ?? null);
        $this->trackingId = isset($raw->tracking_id) ? Value::text($raw->tracking_id) : null;
        $this->amounts = AmountPair::decode($raw->amounts ?? null);
    }
}
