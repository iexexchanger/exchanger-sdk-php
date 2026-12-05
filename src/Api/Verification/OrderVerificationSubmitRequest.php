<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Config;
use stdClass;

/**
 * Supplies the verification steps to submit against one existing exchange order.
 */
final readonly class OrderVerificationSubmitRequest
{
    /**
     * Selects the identity and card checks included in the submission.
     *
     * @param IdentityVerificationCreateRequest|null $identity
     * @param CardVerificationCreateRequest|null $card
     */
    public function __construct(
        public ?IdentityVerificationCreateRequest $identity = null,
        public ?CardVerificationCreateRequest $card = null,
    ) {
    }

    /**
     * Builds the request while preserving omission of an unselected verification step.
     *
     * @internal
     *
     * @param int $maxBytes Maximum encoded request bytes passed to the nested identity form.
     * @return stdClass
     */
    public function toPayload(int $maxBytes = Config::DEFAULT_MAX_REQUEST_BODY_BYTES): stdClass
    {
        return (object) array_filter([
            'identity' => $this->identity?->toPayload($maxBytes),
            'card' => $this->card?->toPayload(),
        ], static fn (mixed $value): bool => $value !== null);
    }
}
