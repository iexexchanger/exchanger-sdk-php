<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Groups the identifiers the installation exposes for catalog filtering.
 *
 * Retain the published values when narrowing the route search.
 *
 * @see PaymentSystem
 */
final readonly class PaymentSystemFilters extends Record
{
    /**
     * @var list<int>|null
     */
    public ?array $ids;

    /**
     * Decodes the ids property as a list of integer catalog identifiers.
     *
     * An omitted list maps to null so callers can distinguish absent filter metadata
     * from an explicitly empty selection.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->ids = isset($raw->ids) ? Value::items($raw->ids, Value::integer(...)) : null;
    }
}
