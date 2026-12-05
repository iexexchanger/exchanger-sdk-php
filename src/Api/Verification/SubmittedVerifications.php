<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Holds the verification records submitted together for an order.
 */
final readonly class SubmittedVerifications
{
    /**
     * Retains the verification results that were present in the server response.
     *
     * @param IdentityVerification|null $identity
     * @param CardVerification|null $card
     */
    public function __construct(public ?IdentityVerification $identity, public ?CardVerification $card)
    {
    }

    /**
     * Decodes the submitted identity and card records when present.
     *
     * @internal
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);
        $identity = $payload->value('identity');
        $card = $payload->value('card');

        return new self(
            $identity === null ? null : IdentityVerification::fromPayload($identity, $metadata),
            $card === null ? null : CardVerification::fromPayload($card, $metadata),
        );
    }
}
