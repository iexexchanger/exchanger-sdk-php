<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies a possible destination status by its numeric ID or key.
 *
 * The allowed actions describe how a transition can be requested.
 *
 * @see OrderActions
 */
final readonly class OrderTransition extends Record
{
    public ?int $id;

    public ?string $key;

    /**
     * Maps the destination ID and key to independently nullable properties.
     *
     * A supplied ID must be an integer, while a textual key retains its exact spelling
     * for matching against the status dictionary.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = isset($raw->id) ? Value::integer($raw->id) : null;
        $this->key = isset($raw->key) ? Value::text($raw->key) : null;
    }
}
