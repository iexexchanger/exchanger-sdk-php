<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Describes the actions the current API key may request for the present order state.
 */
final readonly class OrderActions
{
    /**
     * Stores the advertised action map and associated workflow information.
     *
     * @param stdClass $allowedActions
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public stdClass $allowedActions,
        public stdClass $wire,
    ) {
    }

    /**
     * Decodes the exchanger's result and validates the stable wire fields.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $payload = ExchangePayload::object($payload, $metadata);

        return new self(
            allowedActions: ExchangePayload::object($payload->allowed_actions ?? null, $metadata),
            wire: $payload,
        );
    }
}
