<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Provides the identifier and trace values for a sample notification.
 *
 * Correlate these values with the test receiver before enabling real events.
 *
 * @see WebhookTestResult
 */
final readonly class WebhookTestResultEvent extends Record
{
    public string $id;

    public string $type;

    public string $status;

    public ?string $requestId;

    public ?string $correlationId;

    /**
     * Decodes the sample's ID, event type and current scheduling status as required
     * strings.
     *
     * Optional request_id and correlation_id values are read separately because they
     * identify different parts of the delivery trace.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::text($raw->id ?? null);
        $this->type = Value::text($raw->type ?? null);
        $this->status = Value::text($raw->status ?? null);
        $this->requestId = isset($raw->request_id) ? Value::text($raw->request_id) : null;
        $this->correlationId = isset($raw->correlation_id) ? Value::text($raw->correlation_id) : null;
    }
}
