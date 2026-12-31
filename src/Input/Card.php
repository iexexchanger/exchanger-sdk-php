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
     * Preserves card formatting, optional order scope and photo ordering.
     *
     * @param string $cardNumber Number as supplied by the customer, including any formatting.
     * @param string $fileIntent Committed intent ID for the primary card photograph.
     * @param string|null $order The order scope required by the current verification flow.
     * @param int|null $currencyId Currency context for a verification tied to one payment method.
     * @param string|null $name Cardholder name entered on the verification form.
     * @param list<string>|null $additionalFileIntents
     *
     * @throws InputException If the photo list contains duplicates, exceeds five extra images or reuses the primary image.
     */
    public function __construct(
        #[SensitiveParameter] string $cardNumber,
        #[SensitiveParameter] string $fileIntent,
        #[SensitiveParameter] ?string $order = null,
        ?int $currencyId = null,
        #[SensitiveParameter] ?string $name = null,
        #[SensitiveParameter] ?array $additionalFileIntents = null,
    ) {
        if ($additionalFileIntents !== null) {
            $photos = Guard::strings($additionalFileIntents, 5);
            if (count(array_unique($photos)) !== count($photos) || in_array($fileIntent, $photos, true)) {
                throw new InputException('Each card photo requires its own intent.');
            }
        }
        parent::__construct([
            'card_number' => Guard::text($cardNumber),
            'file_intent' => Guard::text($fileIntent),
            'order' => $order,
            'currency_id' => Guard::optionalId($currencyId),
            'name' => $name,
            'additional_file_intents' => $additionalFileIntents,
        ]);
    }
}
