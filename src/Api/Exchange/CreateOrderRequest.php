<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\JsonObjectMap;
use InvalidArgumentException;
use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * Describes the same exchange inputs used by preflight, simulation and order creation.
 *
 * Dynamic field maps retain their JSON object form. File fields accept the opaque tokens
 * returned by the corresponding route-field upload operation.
 */
final readonly class CreateOrderRequest implements JsonSerializable
{
    /**
     * Combines pricing and optional customer inputs with a server-issued route snapshot.
     *
     * @param QuoteRequest $quote
     * @param string|null $fromRequisite
     * @param string|null $toRequisite
     * @param RouteSnapshot|null $snapshot
     * @param array<string, mixed>|stdClass|null $fieldsIn
     * @param array<string, mixed>|stdClass|null $fieldsOut
     * @param array<string, mixed>|stdClass|null $directionFields
     * @param array<string, mixed>|stdClass|null $userFields
     * @param array<string, mixed>|stdClass|null $extraOut
     * @param string|null $outcomeAmount
     * @param string|null $receiveAmount An alias of outcomeAmount.
     * @param string|null $incomeAccount An alias of fromRequisite.
     * @param string|null $outcomeAccount An alias of toRequisite.
     * @param string|null $country
     * @param array{method: 'office', office_id: int}|array{method: 'courier', address: string}|array{method: 'agreement'}|null $handover
     * @param string|null $deviceType
     */
    public function __construct(
        #[SensitiveParameter] public QuoteRequest $quote,
        #[SensitiveParameter] public ?string $fromRequisite = null,
        #[SensitiveParameter] public ?string $toRequisite = null,
        #[SensitiveParameter] public ?RouteSnapshot $snapshot = null,
        #[SensitiveParameter] public array|stdClass|null $fieldsIn = null,
        #[SensitiveParameter] public array|stdClass|null $fieldsOut = null,
        #[SensitiveParameter] public array|stdClass|null $directionFields = null,
        #[SensitiveParameter] public array|stdClass|null $userFields = null,
        #[SensitiveParameter] public array|stdClass|null $extraOut = null,
        #[SensitiveParameter] public ?string $outcomeAmount = null,
        #[SensitiveParameter] public ?string $receiveAmount = null,
        #[SensitiveParameter] public ?string $incomeAccount = null,
        #[SensitiveParameter] public ?string $outcomeAccount = null,
        #[SensitiveParameter] public ?string $country = null,
        #[SensitiveParameter] public ?array $handover = null,
        #[SensitiveParameter] public ?string $deviceType = null,
    ) {
        foreach ([$outcomeAmount, $receiveAmount] as $amount) {
            if ($amount !== null) {
                QuoteRequest::assertPositiveDecimal($amount);
            }
        }
    }

    /**
     * Produces exchange input with the complete signed snapshot and faithful field maps.
     *
     * @param int $maxBytes Maximum encoded request bytes, used to bound dynamic maps before conversion.
     * @return array{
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
     *     selector_fees?: list<mixed>|stdClass,
     *     from_requisite?: string,
     *     to_requisite?: string,
     *     snapshot?: stdClass,
     *     fields_in?: stdClass,
     *     fields_out?: stdClass,
     *     direction_fields?: stdClass,
     *     user_fields?: stdClass,
     *     extra_out?: stdClass,
     *     outcome_amount?: string,
     *     receive_amount?: string,
     *     income_account?: string,
     *     outcome_account?: string,
     *     country?: string,
     *     handover?: array{method: 'office', office_id: int}|array{method: 'courier', address: string}|array{method: 'agreement'},
     *     device_type?: string
     * }
     */
    public function toPayload(int $maxBytes = Config::DEFAULT_MAX_REQUEST_BODY_BYTES): array
    {
        return $this->quote->toPayload($maxBytes) + array_filter([
            'from_requisite' => $this->fromRequisite,
            'to_requisite' => $this->toRequisite,
            'snapshot' => $this->snapshot?->toPayload(),
            'fields_in' => JsonObjectMap::normalize($this->fieldsIn, $maxBytes),
            'fields_out' => JsonObjectMap::normalize($this->fieldsOut, $maxBytes),
            'direction_fields' => JsonObjectMap::normalize($this->directionFields, $maxBytes),
            'user_fields' => JsonObjectMap::normalize($this->userFields, $maxBytes),
            'extra_out' => JsonObjectMap::normalize($this->extraOut, $maxBytes),
            'outcome_amount' => $this->outcomeAmount,
            'receive_amount' => $this->receiveAmount,
            'income_account' => $this->incomeAccount,
            'outcome_account' => $this->outcomeAccount,
            'country' => $this->country,
            'handover' => $this->handover,
            'device_type' => $this->deviceType,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Encodes the order once so an application can persist the exact bytes for retries.
     *
     * @param int $maxBytes Maximum encoded JSON bytes, matching the intended client's request limit.
     * @return string
     *
     * @throws InvalidArgumentException If a dynamic field cannot be represented or exceeds the JSON budget.
     */
    public function toJson(int $maxBytes = Config::DEFAULT_MAX_REQUEST_BODY_BYTES): string
    {
        return Executor::encodeJson($this->toPayload($maxBytes), $maxBytes);
    }

    /**
     * Exposes only routing and presence flags in ordinary object debugging.
     *
     * @return array{routeId: int|null, hasSnapshot: bool, hasDynamicFields: bool, hasHandover: bool}
     */
    public function __debugInfo(): array
    {
        return [
            'routeId' => $this->quote->routeId,
            'hasSnapshot' => $this->snapshot !== null,
            'hasDynamicFields' => $this->fieldsIn !== null
                || $this->fieldsOut !== null
                || $this->directionFields !== null
                || $this->userFields !== null
                || $this->extraOut !== null,
            'hasHandover' => $this->handover !== null,
        ];
    }

    /**
     * Keeps generic JSON diagnostics separate from the explicit wire body.
     *
     * @return array{routeId: int|null, hasSnapshot: bool, hasDynamicFields: bool, hasHandover: bool}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
