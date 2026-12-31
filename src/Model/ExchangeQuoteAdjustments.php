<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Records which city, fees and verification choices affected the calculated price.
 *
 * The server determines the actual adjustment amounts.
 *
 * @see ExchangeQuote
 */
final readonly class ExchangeQuoteAdjustments extends Record
{
    public ?int $cityId;

    /**
     * @var list<ExchangeSelectedFee>|null
     */
    public ?array $selectedFees;

    /**
     * @var list<mixed>|null
     */
    public ?array $checkboxFees;

    public ?bool $cardVerificationRequired;

    /**
     * Converts selected_fees into scoped ExchangeSelectedFee records.
     *
     * Match the selected fee IDs and scopes against the quote's available options.
     * Entries in checkbox_fees preserve their installation-specific values.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->cityId = isset($raw->city_id) ? Value::integer($raw->city_id) : null;
        $this->selectedFees = isset($raw->selected_fees) ? Value::items($raw->selected_fees, ExchangeSelectedFee::decode(...)) : null;
        $this->checkboxFees = isset($raw->checkbox_fees) ? Value::items($raw->checkbox_fees, Value::extension(...)) : null;
        $this->cardVerificationRequired = isset($raw->card_verification_required) ? Value::flag($raw->card_verification_required) : null;
    }
}
