<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Lists a schema revision, its parent contract and retrieval endpoint.
 *
 * Fetch the document by its key when your integration needs the field definitions.
 *
 * @see \IEXExchanger\Sdk\Resources\Registry::publicSchemas()
 * @see \IEXExchanger\Sdk\Resources\Registry::schemas()
 */
final readonly class SchemaRegistryItem extends Record
{
    public string $key;

    public string $title;

    public string $version;

    public string $contract;

    public string $contentType;

    public string $endpoint;

    /**
     * Binds the schema key and version to the contract named by the registry.
     *
     * Both content_type and endpoint are required so consumers can locate the document
     * and identify its advertised format.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->key = Value::text($raw->key ?? null);
        $this->title = Value::text($raw->title ?? null);
        $this->version = Value::text($raw->version ?? null);
        $this->contract = Value::text($raw->contract ?? null);
        $this->contentType = Value::text($raw->content_type ?? null);
        $this->endpoint = Value::text($raw->endpoint ?? null);
    }
}
