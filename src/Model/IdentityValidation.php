<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Provides per-field constraints for identity answers and documents.
 *
 * File restrictions apply to the field that declares them.
 *
 * @see IdentityVerificationField
 */
final readonly class IdentityValidation extends Record
{
    public ?int $min;

    public ?int $max;

    public ?string $regex;

    /**
     * @var list<string>|null
     */
    public ?array $mimes;

    public ?int $maxMb;

    public ?int $maxFiles;

    /**
     * Reads optional minimum and maximum values independently of the regular expression.
     *
     * Document fields may additionally supply MIME strings and separate integer limits
     * for file count and size in megabytes.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->min = isset($raw->min) ? Value::integer($raw->min) : null;
        $this->max = isset($raw->max) ? Value::integer($raw->max) : null;
        $this->regex = isset($raw->regex) ? Value::text($raw->regex) : null;
        $this->mimes = isset($raw->mimes) ? Value::items($raw->mimes, Value::text(...)) : null;
        $this->maxMb = isset($raw->max_mb) ? Value::integer($raw->max_mb) : null;
        $this->maxFiles = isset($raw->max_files) ? Value::integer($raw->max_files) : null;
    }
}
