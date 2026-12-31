<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Internal\SavedExchange;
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
     * @param 'fixed'|'floating'|null $typeRate Omit the choice to use the route's default pricing mode.
     * @param list<Fee>|null $selectedFees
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
        #[SensitiveParameter] ?string $typeRate = null,
        #[SensitiveParameter] ?array $selectedFees = null,
        #[SensitiveParameter] ?array $checkboxAgreements = null,
        ?bool $cardVerificationRequired = null,
        #[SensitiveParameter] ?string $promoCode = null,
    ) {
        Guard::rateMode($typeRate);
        $this->routeId = Guard::routeId($route->parameters());
        parent::__construct($route->parameters() + [
            'amount' => Guard::amount($amount),
            'city_id' => Guard::optionalId($cityId),
            'type_rate' => $typeRate,
            'selected_fees' => $selectedFees === null ? null : self::feeFields($selectedFees),
            'checkbox_agreements' => $checkboxAgreements === null ? null : Guard::agreements(Guard::map($checkboxAgreements)),
            'card_verification_required' => $cardVerificationRequired,
            'promo_code' => Guard::optionalText($promoCode, 64),
        ]);
    }

    /**
     * Validate dynamic PHP arguments before extracting the selected options.
     * Reject an oversized list before any submitted fee could be omitted.
     *
     * @param array<array-key, mixed> $fees
     * @return list<array<string, mixed>>
     *
     * @throws InputException If the input is not a list of at most 128 Fee objects.
     */
    private static function feeFields(#[SensitiveParameter] array $fees): array
    {
        if (!array_is_list($fees) || count($fees) > SavedExchange::MAX_SELECTED_FEES) {
            throw new InputException('Expected a list of at most 128 fee selections.');
        }

        $fields = [];
        foreach ($fees as $fee) {
            if (!$fee instanceof Fee) {
                throw new InputException('Expected a fee selection.');
            }
            $fields[] = $fee->fields();
        }

        return $fields;
    }

    /**
     * Checks the saved selector and pricing terms without re-encoding the request.
     * Return the selected route alongside the bytes to check the quoted direction.
     *
     * @param self|string $input Pricing choices or their original JSON representation.
     * @param int $maxBytes Maximum size of the encoded quote request.
     *
     * @internal
     * @return array{json: string, routeId: int|null}
     *
     * @throws InputException When a saved request contains invalid or unsupported pricing fields.
     */
    public static function prepare(#[SensitiveParameter] self|string $input, int $maxBytes): array
    {
        if ($input instanceof self) {
            return ['json' => $input->json($maxBytes), 'routeId' => $input->routeId];
        }
        $body = self::inspect($input, $maxBytes);
        return ['json' => $input, 'routeId' => SavedExchange::validate($body, order: false)];
    }
}
