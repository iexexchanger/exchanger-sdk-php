<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Internal\Http\Executor;
use InvalidArgumentException;
use SensitiveParameter;
use stdClass;

/**
 * Describes the same exchange inputs used by preflight, simulation and order creation.
 *
 * Dynamic field maps retain their JSON object form. File fields accept the opaque tokens
 * returned by the corresponding route-field upload operation.
 */
final readonly class CreateOrderRequest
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
        public ?RouteSnapshot $snapshot = null,
        #[SensitiveParameter] public array|stdClass|null $fieldsIn = null,
        #[SensitiveParameter] public array|stdClass|null $fieldsOut = null,
        #[SensitiveParameter] public array|stdClass|null $directionFields = null,
        #[SensitiveParameter] public array|stdClass|null $userFields = null,
        #[SensitiveParameter] public array|stdClass|null $extraOut = null,
        public ?string $outcomeAmount = null,
        public ?string $receiveAmount = null,
        #[SensitiveParameter] public ?string $incomeAccount = null,
        #[SensitiveParameter] public ?string $outcomeAccount = null,
        public ?string $country = null,
        #[SensitiveParameter] public ?array $handover = null,
        public ?string $deviceType = null,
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
    public function toPayload(): array
    {
        return $this->quote->toPayload() + array_filter([
            'from_requisite' => $this->fromRequisite,
            'to_requisite' => $this->toRequisite,
            'snapshot' => $this->snapshot?->toPayload(),
            'fields_in' => self::map($this->fieldsIn),
            'fields_out' => self::map($this->fieldsOut),
            'direction_fields' => self::map($this->directionFields),
            'user_fields' => self::map($this->userFields),
            'extra_out' => self::map($this->extraOut),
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
        return Executor::encodeJson($this->toPayload(), $maxBytes);
    }

    /**
     * Preserves the JSON object representation, including for an empty PHP array.
     *
     * @param array<string, mixed>|stdClass|null $map
     * @return stdClass|null
     */
    private static function map(array|stdClass|null $map): ?stdClass
    {
        return is_array($map) ? (object) $map : $map;
    }
}
