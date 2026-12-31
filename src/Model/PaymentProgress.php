<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Timestamp;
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
     * Checks provider confirmation against its recorded instant. The server derives
     * the flag from that timestamp, independently of the customer's declaration.
     *
     * A legacy payment may have no confirmation or current status. Both fields must
     * still be present so a partial response cannot masquerade as a pending payment.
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
        if ($this->providerConfirmed !== ($this->providerConfirmedAt !== null)
            || ($this->providerConfirmedAt !== null && !Timestamp::valid($this->providerConfirmedAt))) {
            throw new ProtocolException('Inconsistent payment confirmation or invalid confirmation time.');
        }
        $this->currentStatus = Value::nullable($raw, 'current_status', ProviderState::decode(...));
        $this->timeline = Value::items($raw->timeline ?? null, OrderPaymentTimelineItem::decode(...));
        $this->timelineTruncated = Value::flag($raw->timeline_truncated ?? null);
    }
}
