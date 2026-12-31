<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the partner and the applicable program rates.
 *
 * Treat account details and negotiated percentages as private.
 *
 * @see PartnerAccount
 */
final readonly class PartnerProfile extends Record
{
    public int $id;

    public string $name;

    public string $email;

    public int $method;

    public float $personalPercent;

    public float $maxPercent;

    /**
     * Separates the integer program method from the two percentage values attached to
     * the account.
     *
     * Both personal_percent and max_percent must be finite numbers before conversion to
     * floating point.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->email = Value::text($raw->email ?? null);
        $this->method = Value::integer($raw->method ?? null);
        $this->personalPercent = Value::number($raw->personal_percent ?? null);
        $this->maxPercent = Value::number($raw->max_percent ?? null);
    }
}
