<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes a versioned collection of identity fields and upload rules.
 *
 * Read the current form before collecting personal information.
 *
 * @see IdentityVerificationRequirements
 */
final readonly class IdentityVerificationForm extends Record
{
    public ?int $id;

    public string $name;

    public ?string $description;

    public string $purpose;

    public int $version;

    /**
     * @var list<IdentityVerificationField>
     */
    public array $fields;

    public IdentityUpload $upload;

    /**
     * Builds the ordered field list from IdentityVerificationField records and checks
     * the shared IdentityUpload settings.
     *
     * The integer version is required even when the form's own ID is explicitly null.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::nullable($raw, 'id', Value::integer(...));
        $this->name = Value::text($raw->name ?? null);
        $this->description = Value::nullable($raw, 'description', Value::text(...));
        $this->purpose = Value::text($raw->purpose ?? null);
        $this->version = Value::integer($raw->version ?? null);
        $this->fields = Value::items($raw->fields ?? null, IdentityVerificationField::decode(...));
        $this->upload = IdentityUpload::decode($raw->upload ?? null);
    }
}
