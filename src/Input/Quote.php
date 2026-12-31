<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Describes the give-side amount and pricing choices used throughout an exchange.
 * Pass decimal text without exponents to preserve precision and scale.
 */
final readonly class Quote extends Body
{
    private ?int $routeId;

    /**
     * Selects the route and optional pricing choices advertised by the catalog.
     *
     * @param string $amount Positive decimal text on the give side of the selected route.
     * @param Route $route One route or a pair of currencies selected by the caller.
     * @param int|null $cityId Location for a direction that offers city-specific terms.
     * @param int|string|null $typeRate A supported fixed or floating rate selection.
     * @param array<array-key, Fee>|null $selectedFees
     * @param array<array-key, bool>|null $checkboxAgreements
     * @param bool|null $cardVerificationRequired Explicit card check selection, omitted when the route decides.
     * @param string|null $promoCode Promotion to apply when calculating the customer’s rate.
     *
     * @throws InputException When the amount, identifiers, rate mode or fee list is malformed.
     */
    public function __construct(
        #[SensitiveParameter] string $amount,
        #[SensitiveParameter] Route $route,
        ?int $cityId = null,
        #[SensitiveParameter] string|int|null $typeRate = null,
        #[SensitiveParameter] ?array $selectedFees = null,
        #[SensitiveParameter] ?array $checkboxAgreements = null,
        ?bool $cardVerificationRequired = null,
        #[SensitiveParameter] ?string $promoCode = null,
    ) {
        if (!in_array($typeRate, [null, 0, 1, '0', '1', 'fixed', 'floating'], true)) {
            throw new InputException('Unsupported rate mode.');
        }
        if ($selectedFees !== null && (count($selectedFees) > 1_024 || !array_is_list($selectedFees))) {
            throw new InputException('Expected a list of fee selections.');
        }

        $this->routeId = Guard::routeId($route->parameters());
        parent::__construct($route->parameters() + [
            'amount' => Guard::amount($amount),
            'city_id' => Guard::optionalId($cityId),
            'type_rate' => $typeRate,
            'selected_fees' => $selectedFees === null ? null : array_map(static fn (Fee $fee): array => $fee->fields(), $selectedFees),
            'checkbox_agreements' => Guard::map($checkboxAgreements),
            'card_verification_required' => $cardVerificationRequired,
            'promo_code' => $promoCode === null ? null : Guard::text($promoCode, 64),
        ]);
    }

    /**
     * Confirms a saved amount is still decimal text without re-encoding it.
     * Return the selected route alongside the bytes to check the quoted direction.
     *
     * @param self|string $input Pricing choices or their original JSON representation.
     * @param int $maxBytes Maximum size of the encoded quote request.
     *
     * @internal
     * @return array{json: string, routeId: int|null}
     *
     * @throws InputException When the saved object omits a valid decimal amount.
     */
    public static function prepare(#[SensitiveParameter] self|string $input, int $maxBytes): array
    {
        if ($input instanceof self) {
            return ['json' => $input->json($maxBytes), 'routeId' => $input->routeId];
        }
        $body = self::inspect($input, $maxBytes);
        Guard::amount($body->amount ?? null);

        return ['json' => $input, 'routeId' => Guard::routeId((array) $body)];
    }
}
