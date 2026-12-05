<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Lists available payout methods and the current balance and confirmation rules.
 */
final readonly class PayoutMethods
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param PayoutBalance $balance
     * @param bool $confirmationRequired
     * @param list<PayoutMethod> $methods
     */
    public function __construct(
        public PayoutBalance $balance,
        public bool $confirmationRequired,
        public array $methods,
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
            balance: PayoutBalance::fromPayload($payload->value('balance'), $metadata),
            confirmationRequired: $payload->boolean('confirmation_required'),
            methods: $payload->map('methods', PayoutMethod::fromPayload(...)),
        );
    }
}
