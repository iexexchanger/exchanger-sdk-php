<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use SensitiveParameter;

/**
 * Supplies a card number and committed image intents for a card verification request.
 */
final readonly class CardVerificationCreateRequest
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
        public string $fileIntent,
        public string|int|null $order = null,
        public string|int|null $orderId = null,
        public ?int $currencyId = null,
        public ?string $name = null,
        public ?array $additionalFileIntents = null,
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
     * @return array{order: int|string|null, currencyId: int|null}
     */
    public function __debugInfo(): array
    {
        return ['order' => $this->order ?? $this->orderId, 'currencyId' => $this->currencyId];
    }
}
