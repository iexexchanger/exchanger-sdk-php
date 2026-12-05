<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use JsonSerializable;
use SensitiveParameter;

/**
 * Supplies a card number and committed image intents for a card verification request.
 */
final readonly class CardVerificationCreateRequest implements JsonSerializable
{
    /**
     * Associates the card and images with the currency or order selected by the caller.
     *
     * @param string $cardNumber
     * @param string $fileIntent
     * @param string|int|null $order
     * @param string|int|null $orderId
     * @param int|null $currencyId
     * @param string|null $name
     * @param list<string>|null $additionalFileIntents
     */
    public function __construct(
        #[SensitiveParameter] private string $cardNumber,
        #[SensitiveParameter] public string $fileIntent,
        #[SensitiveParameter] public string|int|null $order = null,
        #[SensitiveParameter] public string|int|null $orderId = null,
        public ?int $currencyId = null,
        #[SensitiveParameter] public ?string $name = null,
        #[SensitiveParameter] public ?array $additionalFileIntents = null,
    ) {
    }

    /**
     * Builds the submission body with string order references, as required by the API.
     *
     * @internal
     *
     * @return array<string, string|int|list<string>>
     */
    public function toPayload(): array
    {
        return array_filter([
            'card_number' => $this->cardNumber,
            'file_intent' => $this->fileIntent,
            'order' => $this->order === null ? null : (string) $this->order,
            'order_id' => $this->orderId === null ? null : (string) $this->orderId,
            'currency_id' => $this->currencyId,
            'name' => $this->name,
            'additional_file_intents' => $this->additionalFileIntents,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Keeps card numbers and document identifiers out of diagnostic dumps.
     *
     * @return array{hasOrder: bool, currencyId: int|null}
     */
    public function __debugInfo(): array
    {
        return ['hasOrder' => $this->order !== null || $this->orderId !== null, 'currencyId' => $this->currencyId];
    }

    /**
     * Uses the redacted diagnostic shape for generic JSON serialization.
     *
     * @return array{hasOrder: bool, currencyId: int|null}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
