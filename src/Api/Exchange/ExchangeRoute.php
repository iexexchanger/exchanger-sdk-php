<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Describes an available exchange direction and its source and destination currencies.
 */
final readonly class ExchangeRoute
{
    /**
     * Stores route identity, availability and the published route data.
     *
     * @param int $id
     * @param int $status
     * @param bool $enabled
     * @param string|null $name
     * @param CurrencySummary|null $from
     * @param CurrencySummary|null $to
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public int $id,
        public int $status,
        public bool $enabled,
        public ?string $name,
        public ?CurrencySummary $from,
        public ?CurrencySummary $to,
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
            status: ExchangePayload::integer($payload->status ?? null, 'status', $metadata),
            enabled: ExchangePayload::boolean($payload->is_enabled ?? null, 'is_enabled', $metadata),
            name: ExchangePayload::nullableString($payload->name ?? null, 'name', $metadata),
            from: ($payload->from ?? null) === null ? null : CurrencySummary::fromPayload($payload->from ?? null, $metadata),
            to: ($payload->to ?? null) === null ? null : CurrencySummary::fromPayload($payload->to ?? null, $metadata),
            wire: $payload,
        );
    }
}
