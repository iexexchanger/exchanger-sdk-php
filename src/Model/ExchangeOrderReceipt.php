<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies proof of payment stored for an order.
 *
 * A successful attachment confirms storage only, while settlement is reported
 * separately.
 *
 * @see ExchangeOrderReceipts
 * @see \IEXExchanger\Sdk\Resources\Payments::attachReceipt()
 */
final readonly class ExchangeOrderReceipt extends Record
{
    public int $id;

    public ?string $mimeType;

    public ?int $sizeBytes;

    public ?string $createdAt;

    /**
     * Requires an integer receipt ID even when the server cannot supply complete file
     * metadata.
     *
     * The MIME type, size in bytes and creation time each accept an explicit null but
     * must appear in the record.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->mimeType = Value::nullable($raw, 'mime_type', Value::text(...));
        $this->sizeBytes = Value::nullable($raw, 'size_bytes', Value::integer(...));
        $this->createdAt = Value::nullable($raw, 'created_at', Value::text(...));
    }
}
