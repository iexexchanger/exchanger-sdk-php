<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use InvalidArgumentException;
use JsonSerializable;
use SensitiveParameter;

/**
 * Supplies the destination and optional exact debit amount for a payout or preview.
 */
final readonly class PartnerPayoutCreateRequest implements JsonSerializable
{
    /**
     * Selects a payout method and preserves the original decimal string.
     *
     * @param int $currencyId Use an ID returned by the payout methods endpoint.
     * @param string $wallet
     * @param string|null $amount The base currency debit. Null selects the entire available balance.
     *
     * @throws InvalidArgumentException If the currency ID or amount cannot be represented by the API.
     */
    public function __construct(public int $currencyId, #[SensitiveParameter] public string $wallet, #[SensitiveParameter] public ?string $amount = null)
    {
        if ($currencyId < 1) {
            throw new InvalidArgumentException('A payout currency ID must be positive.');
        }
        if ($amount !== null && preg_match('/\A[0-9]{1,30}(?:\.[0-9]{1,18})?\z/', $amount) !== 1) {
            throw new InvalidArgumentException('A payout amount must be an unsigned decimal string in the API format.');
        }
    }

    /**
     * Builds the payout body. Omitting the amount preserves the server's full-balance behavior.
     *
     * @internal
     *
     * @return array{currency_id: int, wallet: string, amount?: string}
     */
    public function toPayload(): array
    {
        $payload = ['currency_id' => $this->currencyId, 'wallet' => $this->wallet];

        if ($this->amount !== null) {
            $payload['amount'] = $this->amount;
        }

        return $payload;
    }

    /**
     * Keeps the destination wallet and debit amount out of object dumps.
     *
     * @return array{currencyId: int, hasAmount: bool}
     */
    public function __debugInfo(): array
    {
        return ['currencyId' => $this->currencyId, 'hasAmount' => $this->amount !== null];
    }

    /**
     * Uses the redacted diagnostic shape for generic JSON serialization.
     *
     * @return array{currencyId: int, hasAmount: bool}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
