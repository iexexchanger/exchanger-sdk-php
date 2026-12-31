<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Tracks a submitted payment card through review.
 *
 * The response provides a masked card number and may include private image links.
 *
 * @see VerificationSubmissions
 * @see \IEXExchanger\Sdk\Resources\Verification::card()
 * @see \IEXExchanger\Sdk\Resources\Verification::submitCard()
 */
final readonly class CardVerification extends Record
{
    public int $id;

    public ?string $uuid;

    public ?int $orderId;

    public ?int $currencyId;

    public ?string $name;

    public string $cardMask;

    public VerificationStatus $status;

    public CardVerificationFile $file;

    /**
     * @var list<CardVerificationAdditionalFile>
     */
    public array $additionalFiles;

    public ?string $message;

    public ?string $createdAt;

    public ?string $updatedAt;

    /**
     * Binds the numeric verification ID and card_mask to a status and primary file
     * record.
     *
     * Each entry in additional_files uses CardVerificationAdditionalFile because
     * supplementary images can carry their own file metadata.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->uuid = isset($raw->uuid) ? Value::text($raw->uuid) : null;
        $this->orderId = isset($raw->order_id) ? Value::integer($raw->order_id) : null;
        $this->currencyId = isset($raw->currency_id) ? Value::integer($raw->currency_id) : null;
        $this->name = isset($raw->name) ? Value::text($raw->name) : null;
        $this->cardMask = Value::text($raw->card_mask ?? null);
        $this->status = VerificationStatus::decode($raw->status ?? null);
        $this->file = CardVerificationFile::decode($raw->file ?? null);
        $this->additionalFiles = Value::items($raw->additional_files ?? null, CardVerificationAdditionalFile::decode(...));
        $this->message = isset($raw->message) ? Value::text($raw->message) : null;
        $this->createdAt = isset($raw->created_at) ? Value::text($raw->created_at) : null;
        $this->updatedAt = isset($raw->updated_at) ? Value::text($raw->updated_at) : null;
    }
}
