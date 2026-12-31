<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the version of the recorded event body.
 *
 * Choose the corresponding receiver contract when inspecting archived events.
 *
 * @see WebhookEvent
 */
final readonly class WebhookEventPayload extends Record
{
    public string $payloadVersion;

    /**
     * Extracts payload_version while retaining the original event payload through the
     * parent record.
     *
     * A missing or unsupported version fails decoding because the event type alone does not identify
     * its payload format.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->payloadVersion = Value::text($raw->payload_version ?? null);
        if ($this->payloadVersion !== 'v2') {
            throw new ProtocolException('Unsupported webhook event payload version.');
        }
    }
}
