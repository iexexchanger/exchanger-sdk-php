<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Combines webhook destinations, supported event names and subscription limits.
 *
 * Review the event catalog before adding another destination.
 *
 * @see \IEXExchanger\Sdk\Resources\Subscriptions::list()
 */
final readonly class Subscriptions extends Record
{
    /**
     * @var list<WebhookEndpoint>
     */
    public array $endpoints;

    /**
     * @var list<WebhookEventCatalogItem>
     */
    public array $events;

    public stdClass $limits;

    /**
     * Decodes endpoints and supported events into separate lists of WebhookEndpoint and
     * WebhookEventCatalogItem objects.
     *
     * The limits section must be an object so installation-specific restrictions retain
     * their original names.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->endpoints = Value::items($raw->endpoints ?? null, WebhookEndpoint::decode(...));
        $this->events = Value::items($raw->events ?? null, WebhookEventCatalogItem::decode(...));
        $this->limits = Value::object($raw->limits ?? null);
    }
}
