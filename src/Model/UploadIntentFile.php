<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Reports the file stored against a completed intent.
 *
 * Match the checksum and size with the chosen document before referencing it in a
 * form.
 *
 * @see UploadIntent
 */
final readonly class UploadIntentFile extends Record
{
    public ?string $path;

    public ?string $originalName;

    public ?string $mime;

    public ?int $size;

    public ?string $checksum;

    /**
     * Reads the stored path independently of the original filename and MIME type.
     *
     * A missing size stays null so an intent awaiting its file is distinguishable from a
     * recorded zero-byte length. When supplied, the SHA-256 digest must contain all
     * 64 hexadecimal digits. The caller can compare it with the original file.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->path = isset($raw->path) ? Value::text($raw->path) : null;
        $this->originalName = isset($raw->original_name) ? Value::text($raw->original_name) : null;
        $this->mime = isset($raw->mime) ? Value::text($raw->mime) : null;
        $this->size = isset($raw->size) ? Value::integer($raw->size) : null;
        $this->checksum = isset($raw->checksum) ? Value::text($raw->checksum) : null;
        if ($this->size !== null && $this->size < 0) {
            throw new ProtocolException('Invalid uploaded file size.');
        }
        if ($this->checksum !== null && preg_match('/\A[0-9a-f]{64}\z/i', $this->checksum) !== 1) {
            throw new ProtocolException('Invalid uploaded file checksum.');
        }
    }
}
