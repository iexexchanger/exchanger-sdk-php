<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Contains the calculated amounts and exchange rate together with pricing details.
 */
final readonly class Quote
{
    /**
     * Stores quoted decimal strings without converting them to floating point.
     *
     * @param ExchangeRoute $route
     * @param string $give
     * @param string $receive
     * @param string $rate
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public ExchangeRoute $route,
        public string $give,
        public string $receive,
        public string $rate,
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
        $amounts = ExchangePayload::object($payload->amounts ?? null, $metadata);
        $rate = ExchangePayload::object($payload->rate ?? null, $metadata);

        return new self(
            route: ExchangeRoute::fromPayload($payload->route ?? null, $metadata),
            give: ExchangePayload::decimal($amounts->give ?? null, 'give', $metadata),
            receive: ExchangePayload::decimal($amounts->receive ?? null, 'receive', $metadata),
            rate: ExchangePayload::decimal($rate->value ?? null, 'value', $metadata),
            wire: $payload,
        );
    }
}
