<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes one supplementary card image, including its preview and upload metadata.
 *
 * Treat both image locations as private.
 *
 * @see CardVerification
 */
final readonly class CardVerificationAdditionalFile extends Record
{
    public ?string $image;

    public ?string $preview;

    public ?string $originalName;

    public ?string $mime;

    public ?int $size;

    /**
     * Reads original_name, mime and size independently of the image and preview links.
     *
     * A missing byte count remains null so the caller can distinguish it from an
     * explicitly reported zero.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->image = isset($raw->image) ? Value::text($raw->image) : null;
        $this->preview = isset($raw->preview) ? Value::text($raw->preview) : null;
        $this->originalName = isset($raw->original_name) ? Value::text($raw->original_name) : null;
        $this->mime = isset($raw->mime) ? Value::text($raw->mime) : null;
        $this->size = isset($raw->size) ? Value::integer($raw->size) : null;
    }
}
