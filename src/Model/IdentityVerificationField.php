<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Defines one input on the published identity form.
 *
 * Bind answers to the field key even if the translated label changes.
 *
 * @see IdentityVerificationForm
 */
final readonly class IdentityVerificationField extends Record
{
    public string $key;

    public string $type;

    public string $label;

    public ?string $placeholder;

    public ?string $helpText;

    public bool $required;

    public int $sort;

    /**
     * @var list<FieldOption>
     */
    public array $options;

    public IdentityValidation $validation;

    /**
     * Connects the key, type and label to an explicit required flag and integer sort
     * position.
     *
     * A field with no constraints can carry an empty list in place of a map.
     * The typed constraints stay empty and the original field retains its wire shape.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->key = Value::text($raw->key ?? null);
        $this->type = Value::text($raw->type ?? null);
        $this->label = Value::text($raw->label ?? null);
        $this->placeholder = Value::nullable($raw, 'placeholder', Value::text(...));
        $this->helpText = Value::nullable($raw, 'help_text', Value::text(...));
        $this->required = Value::flag($raw->required ?? null);
        $this->sort = Value::integer($raw->sort ?? null);
        $this->options = Value::items($raw->options ?? null, FieldOption::decode(...));
        $validation = Value::required($raw, 'validation');
        $this->validation = IdentityValidation::decode($validation === [] ? new stdClass() : $validation);
    }
}
