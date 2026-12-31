<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Records the endpoint affected by an unsubscribe operation.
 *
 * Inspect the deletion flag before retiring the receiver's local configuration.
 *
 * @see \IEXExchanger\Sdk\Resources\Subscriptions::unsubscribe()
 */
final readonly class Removal extends Record
{
    public string $id;

    public bool $deleted;

    /**
     * Reads the deleted endpoint's string identifier and checks the server's
     * acknowledgement.
     *
     * A false deleted flag raises a protocol error even if the HTTP operation succeeded.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::text($raw->id ?? null);
        $this->deleted = Value::flag($raw->deleted ?? null);
        if (!$this->deleted) {
            throw new ProtocolException('The server did not confirm removal.');
        }
    }
}
