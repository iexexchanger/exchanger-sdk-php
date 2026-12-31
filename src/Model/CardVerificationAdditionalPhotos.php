<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Specifies the permitted count, size and media types of supporting card images.
 *
 * Apply these limits before staging the additional files.
 *
 * @see CardRequirements
 */
final readonly class CardVerificationAdditionalPhotos extends Record
{
    public bool $enabled;

    public int $maxCount;

    public int $maxFileSizeMb;

    /**
     * @var list<string>
     */
    public array $acceptedMimeTypes;

    /**
     * Requires an enabled flag alongside integer count and per-file size limits.
     *
     * The accepted_mime_types list is checked entry by entry so a malformed media type
     * cannot enter the selection rules.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->enabled = Value::flag($raw->enabled ?? null);
        $this->maxCount = Value::integer($raw->max_count ?? null);
        $this->maxFileSizeMb = Value::integer($raw->max_file_size_mb ?? null);
        $this->acceptedMimeTypes = Value::items($raw->accepted_mime_types ?? null, Value::text(...));
    }
}
