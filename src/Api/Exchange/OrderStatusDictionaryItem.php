<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Describes a state dictionary entry and its presentation settings.
 */
final readonly class OrderStatusDictionaryItem
{
    /**
     * Stores state flags with the color, class and ordering supplied by the exchanger.
     *
     * @param OrderState $state
     * @param string|null $color
     * @param string|null $cssClass
     * @param bool $allowsOperatorActions
     * @param int $sorting
     */
    public function __construct(
        public OrderState $state,
        public ?string $color,
        public ?string $cssClass,
        public bool $allowsOperatorActions,
        public int $sorting,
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
            state: OrderState::fromPayload($payload, $metadata),
            color: ExchangePayload::nullableString($payload->color ?? null, 'color', $metadata),
            cssClass: ExchangePayload::nullableString($payload->class ?? null, 'class', $metadata),
            allowsOperatorActions: ExchangePayload::boolean($payload->allows_operator_actions ?? null, 'allows_operator_actions', $metadata),
            sorting: ExchangePayload::integer($payload->sorting ?? null, 'sorting', $metadata),
        );
    }
}
