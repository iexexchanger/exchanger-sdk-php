<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Identifies the current order state with its localized name and workflow flags.
 */
final readonly class OrderState
{
    /**
     * Stores status and workflow markers while preserving future state keys.
     *
     * @param int $id
     * @param string $key
     * @param string $name
     * @param string|null $reason
     * @param bool $final
     * @param bool $paymentFlow
     * @param bool $problem
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public int $id,
        public string $key,
        public string $name,
        public ?string $reason,
        public bool $final,
        public bool $paymentFlow,
        public bool $problem,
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
            id: ExchangePayload::integer($payload->id ?? null, 'id', $metadata),
            key: ExchangePayload::string($payload->key ?? null, 'key', $metadata),
            name: ExchangePayload::string($payload->name ?? null, 'name', $metadata),
            reason: ExchangePayload::nullableString($payload->reason ?? null, 'reason', $metadata),
            final: ExchangePayload::boolean($payload->is_final ?? null, 'is_final', $metadata),
            paymentFlow: ExchangePayload::boolean($payload->is_payment_flow ?? null, 'is_payment_flow', $metadata),
            problem: ExchangePayload::boolean($payload->is_problem ?? null, 'is_problem', $metadata),
            wire: $payload,
        );
    }
}
