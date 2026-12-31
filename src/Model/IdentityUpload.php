<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes how to stage documents for the active identity form.
 *
 * Use its purpose and byte limit when creating the upload intent.
 *
 * @see IdentityVerificationForm
 */
final readonly class IdentityUpload extends Record
{
    public string $purpose;

    public string $endpoint;

    /**
     * @var list<string>
     */
    public array $extensions;

    public int $maxBytes;

    /**
     * Requires the upload purpose and endpoint together with a list of permitted
     * extensions.
     *
     * The max_bytes value must be an integer so the file size can be checked in the
     * units reported by the form.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->purpose = Value::text($raw->purpose ?? null);
        $this->endpoint = Value::text($raw->endpoint ?? null);
        $this->extensions = Value::items($raw->extensions ?? null, Value::text(...));
        $this->maxBytes = Value::integer($raw->max_bytes ?? null);
    }
}
