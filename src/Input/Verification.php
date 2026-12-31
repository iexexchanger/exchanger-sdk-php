<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use SensitiveParameter;

/**
 * Submits one or both required verification forms for a specific exchange order.
 * The order is selected in the request path.
 */
final readonly class Verification extends Body
{
    /**
     * Omits absent sections so a partial submission contains only selected forms.
     *
     * @param Identity|null $identity Structured answers and their uploaded evidence.
     * @param Card|null $card Cardholder details and committed photo intents.
     *
     * @throws InputException If neither form was selected for submission.
     */
    public function __construct(
        #[SensitiveParameter] ?Identity $identity = null,
        #[SensitiveParameter] ?Card $card = null,
    ) {
        if ($identity === null && $card === null) {
            throw new InputException('Supply identity or card evidence.');
        }
        parent::__construct([
            'identity' => $identity?->fields(),
            'card' => $card?->fields(),
        ]);
    }
}
