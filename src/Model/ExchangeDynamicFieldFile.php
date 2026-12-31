<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Specifies which files an exchange field accepts, including type and count
 * restrictions.
 *
 * Check these rules before sending an upload.
 *
 * @see ExchangeDynamicField
 */
final readonly class ExchangeDynamicFieldFile extends Record
{
    /**
     * @var list<string>|null
     */
    public ?array $allowedTypes;

    /**
     * @var list<string>|null
     */
    public ?array $allowedExtensions;

    public ?string $accept;

    public ?int $maxFileSizeMb;

    public ?int $maxFiles;

    /**
     * Checks the allowed_types and allowed_extensions lists independently of the accept
     * string.
     *
     * Optional integer limits retain the distinction between the maximum number of files
     * and the size allowed for one file.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->allowedTypes = isset($raw->allowed_types) ? Value::items($raw->allowed_types, Value::text(...)) : null;
        $this->allowedExtensions = isset($raw->allowed_extensions) ? Value::items($raw->allowed_extensions, Value::text(...)) : null;
        $this->accept = isset($raw->accept) ? Value::text($raw->accept) : null;
        $this->maxFileSizeMb = isset($raw->max_file_size_mb) ? Value::integer($raw->max_file_size_mb) : null;
        $this->maxFiles = isset($raw->max_files) ? Value::integer($raw->max_files) : null;
    }
}
