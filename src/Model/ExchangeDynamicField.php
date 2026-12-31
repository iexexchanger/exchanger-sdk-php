<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes a single customer input.
 *
 * Submit its key and the original option value, and evaluate conditional
 * requirements within the same group.
 *
 * @see ExchangeDynamicFields
 */
final readonly class ExchangeDynamicField extends Record
{
    public string $key;

    public string $type;

    public bool $required;

    public ?FieldCondition $requiredWhen;

    public ?bool $showLabel;

    public ?string $label;

    public ?string $placeholder;

    public ?string $description;

    public ?string $example;

    public ?string $contentType;

    public ?FieldValidation $validation;

    public ?bool $displayScanQr;

    public ?string $mask;

    public ?string $maskPlaceholder;

    public ?string $walletValidatorType;

    /**
     * @var list<FieldOption>|null
     */
    public ?array $options;

    public ?ExchangeDynamicFieldFile $file;

    public ?FieldUploadTarget $upload;

    /**
     * Requires a field key, input type and unconditional required flag before decoding
     * optional behavior.
     *
     * A required_when object becomes a FieldCondition, while the file rules and upload
     * destination use separate models.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->key = Value::text($raw->key ?? null);
        $this->type = Value::text($raw->type ?? null);
        $this->required = Value::flag($raw->required ?? null);
        $this->requiredWhen = isset($raw->required_when) ? FieldCondition::decode($raw->required_when) : null;
        $this->showLabel = isset($raw->show_label) ? Value::flag($raw->show_label) : null;
        $this->label = isset($raw->label) ? Value::text($raw->label) : null;
        $this->placeholder = isset($raw->placeholder) ? Value::text($raw->placeholder) : null;
        $this->description = isset($raw->description) ? Value::text($raw->description) : null;
        $this->example = isset($raw->example) ? Value::text($raw->example) : null;
        $this->contentType = isset($raw->content_type) ? Value::text($raw->content_type) : null;
        $this->validation = isset($raw->validation) ? FieldValidation::decode($raw->validation) : null;
        $this->displayScanQr = isset($raw->display_scan_qr) ? Value::flag($raw->display_scan_qr) : null;
        $this->mask = isset($raw->mask) ? Value::text($raw->mask) : null;
        $this->maskPlaceholder = isset($raw->mask_placeholder) ? Value::text($raw->mask_placeholder) : null;
        $this->walletValidatorType = isset($raw->wallet_validator_type) ? Value::text($raw->wallet_validator_type) : null;
        $this->options = isset($raw->options) ? Value::items($raw->options, FieldOption::decode(...)) : null;
        $this->file = isset($raw->file) ? ExchangeDynamicFieldFile::decode($raw->file) : null;
        $this->upload = isset($raw->upload) ? FieldUploadTarget::decode($raw->upload) : null;
    }

    /**
     * Resolves required_when against siblings in the same form group.
     * Compare exact option codes so that leading zeros remain significant.
     *
     * @param array<string, mixed> $answers
     * @return bool Whether the current answers make this field mandatory.
     */
    public function isRequired(#[SensitiveParameter] array $answers): bool
    {
        $condition = $this->requiredWhen;

        return $this->required || ($condition !== null && ($answers[$condition->field] ?? null) === $condition->value);
    }
}
