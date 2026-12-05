<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Combines an exchange quote with the signed route snapshot returned for that calculation.
 */
final readonly class QuoteResult
{
    /**
     * Pairs the quote with the snapshot that can be forwarded when creating an order.
     *
     * @param Quote $quote
     * @param RouteSnapshot $snapshot
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public Quote $quote,
        public RouteSnapshot $snapshot,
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
            quote: Quote::fromPayload($payload->quote ?? null, $metadata),
            snapshot: RouteSnapshot::fromPayload($payload->snapshot ?? null, $metadata),
            wire: $payload,
        );
    }
}
