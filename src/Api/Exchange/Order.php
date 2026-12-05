<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Represents an exchange order and its current state, amounts and public identifiers.
 */
final readonly class Order
{
    /**
     * Stores order data and preserves nested currency, payment and timestamp details.
     *
     * @param int $id
     * @param string $publicId
     * @param string|null $trackingId
     * @param OrderState $status
     * @param string $give
     * @param string $receive
     * @param string|null $rate The displayed rate, which can be a formatted ratio.
     * @param string|null $giveWithCommission
     * @param string|null $receiveWithCommission
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public int $id,
        public string $publicId,
        public ?string $trackingId,
        public OrderState $status,
        public string $give,
        public string $receive,
        public ?string $rate,
        public ?string $giveWithCommission,
        public ?string $receiveWithCommission,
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

        return new self(
            id: ExchangePayload::integer($payload->id ?? null, 'id', $metadata),
            publicId: ExchangePayload::string($payload->public_id ?? null, 'public_id', $metadata),
            trackingId: ExchangePayload::nullableString($payload->tracking_id ?? null, 'tracking_id', $metadata),
            status: OrderState::fromPayload($payload->status ?? null, $metadata),
            give: ExchangePayload::decimal($amounts->give ?? null, 'give', $metadata),
            receive: ExchangePayload::decimal($amounts->receive ?? null, 'receive', $metadata),
            rate: ExchangePayload::nullableString($amounts->rate ?? null, 'rate', $metadata),
            giveWithCommission: ExchangePayload::nullableDecimal($amounts->give_with_commission ?? null, 'give_with_commission', $metadata),
            receiveWithCommission: ExchangePayload::nullableDecimal($amounts->receive_with_commission ?? null, 'receive_with_commission', $metadata),
            wire: $payload,
        );
    }
}
