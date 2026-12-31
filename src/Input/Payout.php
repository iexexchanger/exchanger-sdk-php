<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Describes a partner withdrawal for preview and submission.
 * Omitting the amount requests the entire available balance.
 */
final readonly class Payout extends Body
{
    /**
     * Requires a published payout currency and a nonempty destination.
     * An empty amount is invalid and can never select the full balance.
     *
     * @param int $currencyId Payout method currency returned by the installation.
     * @param string $wallet Destination text sent without implicit normalization.
     * @param string|null $amount Positive decimal text in the base balance currency, or null for all available funds.
     *
     * @throws InputException If the destination, identifier or monetary precision is invalid.
     */
    public function __construct(
        private int $currencyId,
        #[SensitiveParameter] string $wallet,
        #[SensitiveParameter] ?string $amount = null,
    ) {
        parent::__construct([
            'currency_id' => Guard::positive($currencyId),
            'wallet' => Guard::text($wallet, maximum: 191, minimum: 2),
            'amount' => $amount === null ? null : Guard::amount($amount, payout: true),
        ]);
    }

    /**
     * Rechecks the financial parameters without rebuilding saved request bytes.
     * Keep the currency ID with the request to check the destination in the reply.
     *
     * @param self|string $input Withdrawal request or saved document paired with its operation key.
     * @param int $maxBytes Maximum encoded size of the withdrawal instructions.
     *
     * @internal
     * @return array{json: string, currencyId: int}
     *
     * @throws InputException When the saved destination or amount fails validation.
     */
    public static function prepare(#[SensitiveParameter] self|string $input, int $maxBytes): array
    {
        if ($input instanceof self) {
            return ['json' => $input->json($maxBytes), 'currencyId' => $input->currencyId];
        }
        $body = self::inspect($input, $maxBytes);
        // An ignored spelling such as "amout" would otherwise withdraw the full balance.
        if (array_diff(array_keys((array) $body), ['currency_id', 'wallet', 'amount']) !== []) {
            throw new InputException('Unexpected field in the saved payout.');
        }
        if (!is_int($body->currency_id ?? null) || !is_string($body->wallet ?? null)) {
            throw new InputException('Invalid saved payout destination.');
        }
        Guard::positive($body->currency_id);
        Guard::text($body->wallet, maximum: 191, minimum: 2);
        if (isset($body->amount)) {
            Guard::amount($body->amount, payout: true);
        }

        return ['json' => $input, 'currencyId' => $body->currency_id];
    }
}
