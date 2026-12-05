<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Internal\Http\JsonObjectMap;
use InvalidArgumentException;
use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * Holds a route selector, a precise give amount and options that affect an exchange quote.
 *
 * Supply either a route ID, both payment-system IDs, or both currency codes.
 * Amounts are decimal strings so the request never passes through floating-point arithmetic.
 *
 * @phpstan-type QuotePayload array{
 *     amount: string,
 *     route_id?: int,
 *     direction_id?: int,
 *     from_currency_id?: int,
 *     to_currency_id?: int,
 *     income_payment_system?: int,
 *     outcome_payment_system?: int,
 *     from?: string,
 *     to?: string,
 *     from_code?: string,
 *     to_code?: string,
 *     city_id?: int,
 *     type_rate?: int|string,
 *     selected_fees?: list<array{id: int, scope?: 'common'|'individual'}>|stdClass,
 *     checkbox_agreements?: stdClass,
 *     card_verification_required?: bool,
 *     promo_code?: string,
 *     selected_fee_type?: string,
 *     selector_fees?: list<mixed>|stdClass
 * }
 */
final readonly class QuoteRequest implements JsonSerializable
{
    /**
     * Describes the pricing input shared by quotes, preflight and order creation.
     *
     * @param string $amount
     * @param int|null $routeId
     * @param int|null $directionId
     * @param int|null $fromCurrencyId
     * @param int|null $toCurrencyId
     * @param int|null $incomePaymentSystem
     * @param int|null $outcomePaymentSystem
     * @param string|null $from
     * @param string|null $to
     * @param string|null $fromCode
     * @param string|null $toCode
     * @param int|null $cityId
     * @param int|string|null $typeRate
     * @param list<array{id: int, scope?: 'common'|'individual'}>|stdClass|null $selectedFees
     * @param array<string, bool>|stdClass|null $checkboxAgreements
     * @param bool|null $cardVerificationRequired
     * @param string|null $promoCode
     * @param string|null $selectedFeeType Legacy selector. Prefer selectedFees.
     * @param list<mixed>|stdClass|null $selectorFees Legacy selector payload.
     *
     * @throws InvalidArgumentException If the give amount is not a positive decimal string.
     */
    public function __construct(
        #[SensitiveParameter] public string $amount,
        public ?int $routeId = null,
        public ?int $directionId = null,
        public ?int $fromCurrencyId = null,
        public ?int $toCurrencyId = null,
        public ?int $incomePaymentSystem = null,
        public ?int $outcomePaymentSystem = null,
        #[SensitiveParameter] public ?string $from = null,
        #[SensitiveParameter] public ?string $to = null,
        #[SensitiveParameter] public ?string $fromCode = null,
        #[SensitiveParameter] public ?string $toCode = null,
        public ?int $cityId = null,
        public int|string|null $typeRate = null,
        #[SensitiveParameter] public array|stdClass|null $selectedFees = null,
        #[SensitiveParameter] public array|stdClass|null $checkboxAgreements = null,
        public ?bool $cardVerificationRequired = null,
        #[SensitiveParameter] public ?string $promoCode = null,
        #[SensitiveParameter] public ?string $selectedFeeType = null,
        #[SensitiveParameter] public array|stdClass|null $selectorFees = null,
    ) {
        self::assertPositiveDecimal($amount);
    }

    /**
     * Maps non-null inputs to their wire names while retaining zero and false values.
     *
     * @param int $maxBytes Maximum encoded request bytes, used to bound checkbox maps before conversion.
     * @return QuotePayload
     */
    public function toPayload(int $maxBytes = Config::DEFAULT_MAX_REQUEST_BODY_BYTES): array
    {
        return array_filter([
            'route_id' => $this->routeId,
            'direction_id' => $this->directionId,
            'from_currency_id' => $this->fromCurrencyId,
            'to_currency_id' => $this->toCurrencyId,
            'income_payment_system' => $this->incomePaymentSystem,
            'outcome_payment_system' => $this->outcomePaymentSystem,
            'from' => $this->from,
            'to' => $this->to,
            'from_code' => $this->fromCode,
            'to_code' => $this->toCode,
            'amount' => $this->amount,
            'city_id' => $this->cityId,
            'type_rate' => $this->typeRate,
            'selected_fees' => $this->selectedFees,
            'checkbox_agreements' => JsonObjectMap::normalize($this->checkboxAgreements, $maxBytes),
            'card_verification_required' => $this->cardVerificationRequired,
            'promo_code' => $this->promoCode,
            'selected_fee_type' => $this->selectedFeeType,
            'selector_fees' => $this->selectorFees,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Checks the amount's positive decimal syntax without a numeric cast.
     *
     * @internal
     *
     * @param string $value
     * @return void
     *
     * @throws InvalidArgumentException If the amount is invalid.
     */
    public static function assertPositiveDecimal(#[SensitiveParameter] string $value): void
    {
        if (preg_match('/\A[0-9]+(?:\.[0-9]+)?\z/D', $value) !== 1 || strspn($value, '0.') === strlen($value)) {
            throw new InvalidArgumentException('An exchange amount must be a positive decimal string.');
        }
    }

    /**
     * Exposes route selection without quote values or caller-supplied codes.
     *
     * @return array{routeId: int|null, directionId: int|null, hasPromoCode: bool}
     */
    public function __debugInfo(): array
    {
        return [
            'routeId' => $this->routeId,
            'directionId' => $this->directionId,
            'hasPromoCode' => $this->promoCode !== null,
        ];
    }

    /**
     * Uses the redacted diagnostic shape for generic JSON serialization.
     *
     * @return array{routeId: int|null, directionId: int|null, hasPromoCode: bool}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
