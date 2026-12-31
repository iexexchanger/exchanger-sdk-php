<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Reports the outcome of a sandbox rehearsal.
 *
 * Use the preflight details to test a checkout flow without submitting an actual
 * exchange.
 *
 * @see \IEXExchanger\Sdk\Resources\Exchange::simulate()
 */
final readonly class Simulation extends Record
{
    public string $id;

    public bool $willCreateOrder;

    public null $createdTaskId;

    public ExchangeOrderPreflight $preflight;

    public string $eventId;

    /**
     * Links the simulation and event identifiers to the decoded preflight assessment.
     *
     * Construction fails unless will_create_order is false and created_task_id is
     * explicitly null, preserving the sandbox's no-write guarantee.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::text($raw->id ?? null);
        $this->willCreateOrder = Value::flag($raw->will_create_order ?? null);
        $this->createdTaskId = Value::nothing(Value::required($raw, 'created_task_id'));
        $this->preflight = ExchangeOrderPreflight::decode($raw->preflight ?? null);
        $this->eventId = Value::text($raw->event_id ?? null);
        if ($this->willCreateOrder) {
            throw new ProtocolException('The simulation returned unexpected write indicators.');
        }
    }
}
