<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Reserves an upload for a declared purpose and target.
 *
 * Check expiration and accepted file rules before committing bytes to its UUID.
 *
 * @see \IEXExchanger\Sdk\Resources\Files::begin()
 * @see \IEXExchanger\Sdk\Resources\Files::commit()
 * @see \IEXExchanger\Sdk\Resources\Files::status()
 */
final readonly class UploadIntent extends Record
{
    public int $id;

    public string $uuid;

    public string $purpose;

    public ?string $resourceType;

    public ?string $resourceId;

    public ?string $fieldKey;

    public string $status;

    /**
     * @var list<string>
     */
    public array $allowedExtensions;

    public int $maxBytes;

    public UploadIntentFile $file;

    public ?string $expiresAt;

    public ?string $committedAt;

    public ?string $consumedAt;

    /**
     * Retains both the numeric record ID and the upload UUID together with the declared
     * purpose and byte limit.
     *
     * The file object is required even while its metadata is empty. A disabled
     * purpose can leave an existing pending slot with no permitted extensions
     * and a zero byte limit. Never treat that zero as unlimited capacity.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->uuid = Value::text($raw->uuid ?? null);
        if ($this->id < 1 || !Value::isUuid($this->uuid)) {
            throw new ProtocolException('Invalid upload intent identifier.');
        }
        $this->purpose = Value::text($raw->purpose ?? null);
        $this->resourceType = isset($raw->resource_type) ? Value::text($raw->resource_type) : null;
        $this->resourceId = isset($raw->resource_id) ? Value::text($raw->resource_id) : null;
        $this->fieldKey = isset($raw->field_key) ? Value::text($raw->field_key) : null;
        $this->status = Value::text($raw->status ?? null);
        if (trim($this->status) === '') {
            throw new ProtocolException('Missing upload intent status.');
        }
        $this->allowedExtensions = Value::items($raw->allowed_extensions ?? null, Value::text(...));
        $this->maxBytes = Value::integer($raw->max_bytes ?? null);
        $disabled = $this->status === 'pending' && $this->allowedExtensions === [];
        if ($this->maxBytes < 0 || ($this->maxBytes === 0 && !$disabled)) {
            throw new ProtocolException('Invalid upload intent size limit.');
        }
        $this->file = UploadIntentFile::decode($raw->file ?? null);
        $this->expiresAt = isset($raw->expires_at) ? Value::text($raw->expires_at) : null;
        $this->committedAt = isset($raw->committed_at) ? Value::text($raw->committed_at) : null;
        $this->consumedAt = isset($raw->consumed_at) ? Value::text($raw->consumed_at) : null;
    }
}
