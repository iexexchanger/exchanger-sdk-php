<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Receives a short-lived token for a file already uploaded to an exchange field.
 *
 * Include it in the matching field group before it expires.
 *
 * @see \IEXExchanger\Sdk\Resources\Files::attachField()
 */
final readonly class OrderFieldUpload extends Record
{
    public string $token;

    public string $publicId;

    public string $name;

    public string $extension;

    public string $mimeType;

    public int $sizeBytes;

    public string $expiresAt;

    /**
     * Binds the returned token to a public file ID and the server's expiration string.
     *
     * The byte count must be an integer, while the original name, extension and MIME
     * type must each be supplied as text.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->token = Value::text($raw->token ?? null);
        $this->publicId = Value::text($raw->public_id ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->extension = Value::text($raw->extension ?? null);
        $this->mimeType = Value::text($raw->mime_type ?? null);
        $this->sizeBytes = Value::integer($raw->size_bytes ?? null);
        $this->expiresAt = Value::text($raw->expires_at ?? null);
    }
}
