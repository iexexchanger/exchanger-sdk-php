<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes text length, masking and wallet validation hints for a field.
 *
 * Local checks can guide input while preflight applies the current server rules.
 *
 * @see ExchangeDynamicField
 */
final readonly class FieldValidation extends Record
{
    public ?int $minLength;

    public ?int $maxLength;

    public ?string $errorMessage;

    public ?bool $removeSpaces;

    public ?bool $hasValidatorCombination;

    public ?bool $showCardBrand;

    /**
     * @var list<string>|null
     */
    public ?array $qrWalletSchemes;

    /**
     * Decodes length bounds and validation flags without assuming defaults for omitted
     * settings.
     *
     * Each qr_wallet_schemes entry must be text, preserving the identifiers returned for
     * wallet scanning.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->minLength = isset($raw->min_length) ? Value::integer($raw->min_length) : null;
        $this->maxLength = isset($raw->max_length) ? Value::integer($raw->max_length) : null;
        $this->errorMessage = isset($raw->error_message) ? Value::text($raw->error_message) : null;
        $this->removeSpaces = isset($raw->remove_spaces) ? Value::flag($raw->remove_spaces) : null;
        $this->hasValidatorCombination = isset($raw->has_validator_combination) ? Value::flag($raw->has_validator_combination) : null;
        $this->showCardBrand = isset($raw->show_card_brand) ? Value::flag($raw->show_card_brand) : null;
        $this->qrWalletSchemes = isset($raw->qr_wallet_schemes) ? Value::items($raw->qr_wallet_schemes, Value::text(...)) : null;
    }
}
