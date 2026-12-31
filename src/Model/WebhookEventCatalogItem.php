<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Pairs a subscription event name with a human-readable title.
 *
 * Send the event name when configuring a destination.
 *
 * @see Subscriptions
 */
final readonly class WebhookEventCatalogItem extends Record
{
    public string $event;

    public string $title;

    /**
     * Reads the event identifier and its display title as distinct required strings.
     *
     * Keeping the event field unchanged allows the published identifier to be used in a
     * subscription regardless of the title's language.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->event = Value::text($raw->event ?? null);
        $this->title = Value::text($raw->title ?? null);
    }
}
