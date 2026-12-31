<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Associates cardholder information with a committed primary image.
 * Additional photos are accepted only when enabled by the current requirements.
 */
final readonly class Card extends Body
{
    /**
     * Preserves card formatting and photo ordering. Supply an order or currency
     * for standalone submissions. A nested card can inherit its order from the path.
     *
     * @param string $cardNumber Number as supplied by the customer, including any formatting.
     * @param string $fileIntent Committed intent UUID for the primary card photograph.
     * @param string|null $order The order scope required by the current verification flow.
     * @param int|null $currencyId Currency context for a verification tied to one payment method.
     * @param string|null $name Cardholder name entered on the verification form.
     * @param list<string>|null $additionalFileIntents
     *
     * @throws InputException For invalid references, oversized fields or more than five extra images.
     */
    public function __construct(
        #[SensitiveParameter] string $cardNumber,
        #[SensitiveParameter] string $fileIntent,
        #[SensitiveParameter] ?string $order = null,
        ?int $currencyId = null,
        #[SensitiveParameter] ?string $name = null,
        #[SensitiveParameter] ?array $additionalFileIntents = null,
    ) {
        Guard::uploadGroups([[$fileIntent], $additionalFileIntents ?? []], 5);
        parent::__construct([
            'card_number' => Guard::text($cardNumber, 255),
            'file_intent' => $fileIntent,
            'order' => $order === null ? null : Guard::text($order, 128),
            'currency_id' => Guard::optionalId($currencyId),
            'name' => Guard::optionalText($name, 255),
            'additional_file_intents' => $additionalFileIntents,
        ]);
    }
}
