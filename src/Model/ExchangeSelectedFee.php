<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies a selected charge within its fee scope.
 *
 * Keep the scope with the ID when a route exposes multiple fee groups.
 *
 * @see ExchangeQuoteAdjustments
 */
final readonly class ExchangeSelectedFee extends Record
{
    public int $id;

    public string $scope;

    /**
     * Requires an integer ID together with the scope string on every selected charge.
     *
     * Retaining both fields lets callers distinguish selections that share a numeric
     * identifier across scopes.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->scope = Value::text($raw->scope ?? null);
    }
}
