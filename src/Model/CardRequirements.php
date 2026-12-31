<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Explains when a card check blocks payment and whether a new submission is
 * permitted.
 *
 * Inspect the current check before requesting another photo.
 *
 * @see VerificationRequirements
 */
final readonly class CardRequirements extends Record
{
    public bool $required;

    public ?int $mode;

    public ?string $description;

    public ?stdClass $settings;

    public ?CardVerificationAdditionalPhotos $additionalPhotos;

    public VerificationStatus $current;

    public ?string $createEndpoint;

    public ?bool $blocksPayment;

    public ?bool $canSubmit;

    /**
     * Decodes current as a VerificationStatus even when the required flag is false.
     *
     * Optional additional_photos supplies its own limits, while an omitted can_submit
     * leaves submission eligibility unspecified.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->required = Value::flag($raw->required ?? null);
        $this->mode = isset($raw->mode) ? Value::integer($raw->mode) : null;
        $this->description = isset($raw->description) ? Value::text($raw->description) : null;
        $this->settings = isset($raw->settings) ? Value::object($raw->settings) : null;
        $this->additionalPhotos = isset($raw->additional_photos) ? CardVerificationAdditionalPhotos::decode($raw->additional_photos) : null;
        $this->current = VerificationStatus::decode($raw->current ?? null);
        $this->createEndpoint = isset($raw->create_endpoint) ? Value::text($raw->create_endpoint) : null;
        $this->blocksPayment = isset($raw->blocks_payment) ? Value::flag($raw->blocks_payment) : null;
        $this->canSubmit = isset($raw->can_submit) ? Value::flag($raw->can_submit) : null;
    }
}
