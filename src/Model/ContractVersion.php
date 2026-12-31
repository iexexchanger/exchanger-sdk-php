<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies a published contract revision and the schemas and headers it depends
 * on.
 *
 * Check its stability before adopting it in an integration.
 *
 * @see \IEXExchanger\Sdk\Resources\Registry::contract()
 * @see \IEXExchanger\Sdk\Resources\Registry::contracts()
 * @see \IEXExchanger\Sdk\Resources\Registry::publicContract()
 * @see \IEXExchanger\Sdk\Resources\Registry::publicContracts()
 */
final readonly class ContractVersion extends Record
{
    public string $key;

    public string $version;

    public string $title;

    public string $status;

    public string $stability;

    public string $description;

    /**
     * @var list<string>
     */
    public array $headers;

    /**
     * @var list<string>
     */
    public array $schemas;

    /**
     * Binds the contract key and revision to the published status, stability and
     * descriptive text.
     *
     * The headers and schemas arrays are validated separately so a schema name remains
     * associated with the correct registry entry.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->key = Value::text($raw->key ?? null);
        $this->version = Value::text($raw->version ?? null);
        $this->title = Value::text($raw->title ?? null);
        $this->status = Value::text($raw->status ?? null);
        $this->stability = Value::text($raw->stability ?? null);
        $this->description = Value::text($raw->description ?? null);
        $this->headers = Value::items($raw->headers ?? null, Value::text(...));
        $this->schemas = Value::items($raw->schemas ?? null, Value::text(...));
    }
}
