<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Tracks the provider's confirmation and recent changes to payment state.
 *
 * When the timeline is truncated, the first entry can be partway through the
 * payment.
 *
 * @see ExchangeOrderPaymentStatus
 */
final readonly class PaymentProgress extends Record
{
    public bool $checking;

    public bool $providerConfirmed;

    public ?string $providerConfirmedAt;

    public ?ProviderState $currentStatus;

    /**
     * @var list<OrderPaymentTimelineItem>
     */
    public array $timeline;

    public bool $timelineTruncated;

    /**
     * Decodes the ordered timeline and the optional current_status independently.
     *
     * The provider_confirmed_at field accepts null so an unconfirmed payment can still
     * report whether checking is active.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->checking = Value::flag($raw->checking ?? null);
        $this->providerConfirmed = Value::flag($raw->provider_confirmed ?? null);
        $this->providerConfirmedAt = Value::nullable($raw, 'provider_confirmed_at', Value::text(...));
        $this->currentStatus = isset($raw->current_status) ? ProviderState::decode($raw->current_status) : null;
        $this->timeline = Value::items($raw->timeline ?? null, OrderPaymentTimelineItem::decode(...));
        $this->timelineTruncated = Value::flag($raw->timeline_truncated ?? null);
    }
}
