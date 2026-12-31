<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Contains feedback linked to a completed order.
 *
 * Check the moderation state before presenting it as a published review.
 *
 * @see \IEXExchanger\Sdk\Resources\Account::review()
 * @see \IEXExchanger\Sdk\Resources\Account::reviews()
 */
final readonly class Review extends Record
{
    public int $id;

    public ReviewStatus $status;

    public ?string $name;

    public ?string $text;

    public int $rating;

    public ?ReviewOrder $order;

    public ReviewTimestamps $timestamps;

    /**
     * Associates the integer rating with the moderation status and review timestamps.
     *
     * The order summary is decoded only when supplied, so feedback can be read without
     * an embedded exchange record.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->status = ReviewStatus::decode($raw->status ?? null);
        $this->name = isset($raw->name) ? Value::text($raw->name) : null;
        $this->text = isset($raw->text) ? Value::text($raw->text) : null;
        $this->rating = Value::integer($raw->rating ?? null);
        $this->order = isset($raw->order) ? ReviewOrder::decode($raw->order) : null;
        $this->timestamps = ReviewTimestamps::decode($raw->timestamps ?? null);
    }
}
