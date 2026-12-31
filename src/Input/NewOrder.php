<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Model\RouteSnapshot;
use SensitiveParameter;

/**
 * Carries pricing, route-specific form answers and a signed snapshot together.
 * Use the same instance for validation and creation, persisting json() before the write.
 */
final readonly class NewOrder extends Body
{
    private ?int $routeId;

    /**
     * Forwards every server snapshot field and keeps each form group's object shape.
     * For file fields supply a list of one-time tokens issued for that group.
     *
     * @param Quote $quote The original selection and exact give-side amount.
     * @param string|null $incomeAccount Account the customer will send funds from.
     * @param string|null $outcomeAccount Destination for the funds the customer will receive.
     * @param RouteSnapshot|null $snapshot The server-issued form and pricing snapshot to forward unchanged.
     * @param string|null $outcomeAmount Optional receive-side amount in plain decimal notation.
     * @param string|null $country Two-letter country code used by the route.
     * @param Handover|null $handover Office, courier or agreed arrangements for a cash exchange.
     * @param array<array-key, mixed>|null $fieldsIn
     * @param array<array-key, mixed>|null $fieldsOut
     * @param array<array-key, mixed>|null $directionFields
     * @param array<array-key, mixed>|null $userFields
     * @param array<array-key, mixed>|null $extraOut
     * @param string|null $deviceType Customer device category recognized by the installation.
     *
     * @throws InputException For invalid form sizes, amount text, country or device identifiers.
     */
    public function __construct(
        #[SensitiveParameter] Quote $quote,
        #[SensitiveParameter] ?string $incomeAccount = null,
        #[SensitiveParameter] ?string $outcomeAccount = null,
        #[SensitiveParameter] ?RouteSnapshot $snapshot = null,
        #[SensitiveParameter] ?string $outcomeAmount = null,
        #[SensitiveParameter] ?string $country = null,
        #[SensitiveParameter] ?Handover $handover = null,
        #[SensitiveParameter] ?array $fieldsIn = null,
        #[SensitiveParameter] ?array $fieldsOut = null,
        #[SensitiveParameter] ?array $directionFields = null,
        #[SensitiveParameter] ?array $userFields = null,
        #[SensitiveParameter] ?array $extraOut = null,
        #[SensitiveParameter] ?string $deviceType = null,
    ) {
        if ($country !== null && preg_match('/\A[a-zA-Z]{2}\z/D', $country) !== 1) {
            throw new InputException('The country must be a two-letter code.');
        }
        $fields = $quote->fields() + [
            'income_account' => $incomeAccount,
            'outcome_account' => $outcomeAccount,
            'snapshot' => $snapshot?->payload(),
            'outcome_amount' => $outcomeAmount === null ? null : Guard::amount($outcomeAmount),
            'country' => $country,
            'handover' => $handover?->fields(),
            'fields_in' => Guard::map($fieldsIn),
            'fields_out' => Guard::map($fieldsOut),
            'direction_fields' => Guard::map($directionFields),
            'user_fields' => Guard::map($userFields),
            'extra_out' => Guard::map($extraOut),
            'device_type' => $deviceType === null ? null : Guard::text($deviceType, 32),
        ];
        $this->routeId = Guard::routeId($fields);
        parent::__construct($fields);
    }

    /**
     * Validates both monetary fields without changing caller-persisted JSON.
     * Keep the selected route with the bytes so a result for a different draft fails.
     *
     * @param self|string $input Approved order or its previously persisted JSON document.
     * @param int $maxBytes Request budget applied before the order can be signed.
     *
     * @internal
     * @return array{json: string, routeId: int|null}
     *
     * @throws InputException If a saved operation has malformed JSON or a non-text monetary field.
     */
    public static function prepare(#[SensitiveParameter] self|string $input, int $maxBytes): array
    {
        if ($input instanceof self) {
            return ['json' => $input->json($maxBytes), 'routeId' => $input->routeId];
        }

        $body = self::inspect($input, $maxBytes);
        Guard::amount($body->amount ?? null);
        if (isset($body->outcome_amount)) {
            Guard::amount($body->outcome_amount);
        }

        return ['json' => $input, 'routeId' => Guard::routeId((array) $body)];
    }
}
