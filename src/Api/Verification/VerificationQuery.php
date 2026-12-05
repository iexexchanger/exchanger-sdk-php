<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

/**
 * Selects an order, a route, or a pair of payment systems for a requirements lookup.
 */
final readonly class VerificationQuery
{
    /**
     * Stores the available selectors for a verification requirements request.
     *
     * @param string|int|null $order
     * @param int|null $routeId
     * @param int|null $incomePaymentSystem
     * @param int|null $outcomePaymentSystem
     */
    public function __construct(
        public string|int|null $order = null,
        public ?int $routeId = null,
        public ?int $incomePaymentSystem = null,
        public ?int $outcomePaymentSystem = null,
    ) {
    }

    /**
     * Emits provided selectors in their documented wire representation.
     *
     * @internal
     *
     * @return array<string, string|int>
     */
    public function toQuery(): array
    {
        return array_filter([
            'order' => $this->order === null ? null : (string) $this->order,
            'route_id' => $this->routeId,
            'income_payment_system' => $this->incomePaymentSystem,
            'outcome_payment_system' => $this->outcomePaymentSystem,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
