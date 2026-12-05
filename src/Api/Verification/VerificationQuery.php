<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use JsonSerializable;
use SensitiveParameter;

/**
 * Selects an order, a route, or a pair of payment systems for a requirements lookup.
 */
final readonly class VerificationQuery implements JsonSerializable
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
        #[SensitiveParameter] public string|int|null $order = null,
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

    /**
     * Shows the selector type without exposing a customer order reference.
     *
     * @return array{hasOrder: bool, routeId: int|null, incomePaymentSystem: int|null, outcomePaymentSystem: int|null}
     */
    public function __debugInfo(): array
    {
        return [
            'hasOrder' => $this->order !== null,
            'routeId' => $this->routeId,
            'incomePaymentSystem' => $this->incomePaymentSystem,
            'outcomePaymentSystem' => $this->outcomePaymentSystem,
        ];
    }

    /**
     * Uses the redacted diagnostic shape for generic JSON serialization.
     *
     * @return array{hasOrder: bool, routeId: int|null, incomePaymentSystem: int|null, outcomePaymentSystem: int|null}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
