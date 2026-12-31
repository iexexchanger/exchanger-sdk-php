<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the referred account associated with a ledger entry.
 *
 * Display personal data only where the partner is authorized to see it.
 *
 * @see PartnerExchange
 */
final readonly class PartnerExchangeClient extends Record
{
    public int $id;

    public string $name;

    public string $email;

    /**
     * Extracts the integer account ID from the client attached to an exchange entry.
     *
     * Both name and email must be strings when this client object is present.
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
    }
}
