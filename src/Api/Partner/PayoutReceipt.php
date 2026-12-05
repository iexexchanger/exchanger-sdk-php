<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Combines the payout with its confirmation requirement and optional replay marker.
 */
final readonly class PayoutReceipt
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param PartnerPayout $payout
     * @param bool $confirmationRequired
     * @param bool|null $replayed
     */
    public function __construct(
        public PartnerPayout $payout,
        public bool $confirmationRequired,
        public ?bool $replayed,
    ) {
    }

    /**
     * Decodes the result without interpreting server-owned identifiers or presentation values.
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

        return new self(
            payout: PartnerPayout::fromPayload($payload->value('payout'), $metadata),
            confirmationRequired: $payload->boolean('confirmation_required'),
            replayed: $payload->nullableBoolean('replayed'),
        );
    }
}
