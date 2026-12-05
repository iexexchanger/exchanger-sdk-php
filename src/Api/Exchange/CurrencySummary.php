<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Identifies a currency and its supported decimal precision.
 */
final readonly class CurrencySummary
{
    /**
     * Stores the currency details returned for an order or exchange route.
     *
     * @param int $id
     * @param int $decimal
     * @param string|null $code
     * @param string|null $network
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public int $id,
        public int $decimal,
        public ?string $code,
        public ?string $network,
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
            decimal: ExchangePayload::integer($payload->decimal ?? null, 'decimal', $metadata),
            code: ExchangePayload::nullableString($payload->code ?? null, 'code', $metadata),
            network: ExchangePayload::nullableString($payload->network ?? null, 'network', $metadata),
            wire: $payload,
        );
    }
}
