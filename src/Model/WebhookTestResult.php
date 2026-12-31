<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Links a sample event to its scheduled deliveries.
 *
 * Inspect the individual delivery attempts to confirm the receiver actually
 * acknowledged the sample.
 *
 * @see \IEXExchanger\Sdk\Resources\Subscriptions::test()
 */
final readonly class WebhookTestResult extends Record
{
    public WebhookTestResultEvent $event;

    /**
     * @var list<TestDelivery>
     */
    public array $deliveries;

    /**
     * Pairs the single test event with the list of TestDelivery records returned by the
     * scheduling operation.
     *
     * Each delivery carries its own endpoint reference so the event ID need not serve as
     * a destination identifier.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->event = WebhookTestResultEvent::decode($raw->event ?? null);
        $this->deliveries = Value::items($raw->deliveries ?? null, TestDelivery::decode(...));
    }
}
