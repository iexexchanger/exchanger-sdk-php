<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes a charge the customer may select.
 *
 * Present its label and description, then use the ID and scope when quoting.
 *
 * @see ExchangeSelectorFees
 * @see FeeSelection
 */
final readonly class FeeOption extends Record
{
    public int $id;

    public string $scope;

    public string $name;

    public string $description;

    /**
     * Validates the numeric fee ID and textual scope alongside both customer-facing
     * strings.
     *
     * A missing description fails decoding even if the server supplied a usable name.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->scope = Value::text($raw->scope ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->description = Value::text($raw->description ?? null);
    }
}
