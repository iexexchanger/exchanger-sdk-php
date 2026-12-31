<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Records the route selected at order creation.
 *
 * Its ID is useful for reconciling an order with the route catalog.
 *
 * @see Order
 */
final readonly class OrderDirection extends Record
{
    public ?int $id;

    public ?string $name;

    /**
     * Reads the optional numeric direction ID independently of its display name.
     *
     * A name-only projection leaves the ID null, so the label cannot be mistaken for a
     * route identifier.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = isset($raw->id) ? Value::integer($raw->id) : null;
        $this->name = isset($raw->name) ? Value::text($raw->name) : null;
    }
}
