<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Contains the order preflight decision and the inputs required by the route.
 *
 * The local decision has no payment or order side effects. External checks can be deferred until creation.
 */
final readonly class Preflight
{
    /**
     * Stores readiness flags, field errors and the quote used for preflight.
     *
     * @param bool $allowed
     * @param bool $canCreateOrder
     * @param stdClass $checks
     * @param list<stdClass> $missingFields
     * @param stdClass $validationErrors
     * @param list<stdClass> $validationIssues
     * @param Quote $quote
     * @param RouteSnapshot $snapshot
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public bool $allowed,
        public bool $canCreateOrder,
        public stdClass $checks,
        public array $missingFields,
        public stdClass $validationErrors,
        public array $validationIssues,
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
            allowed: ExchangePayload::boolean($payload->allowed ?? null, 'allowed', $metadata),
            canCreateOrder: ExchangePayload::boolean($payload->can_create_order ?? null, 'can_create_order', $metadata),
            checks: ExchangePayload::object($payload->checks ?? null, $metadata),
            missingFields: ExchangePayload::mapList($payload->missing_fields ?? null, $metadata, ExchangePayload::object(...)),
            validationErrors: ExchangePayload::object($payload->validation_errors ?? null, $metadata),
            validationIssues: ExchangePayload::mapList($payload->validation_issues ?? null, $metadata, ExchangePayload::object(...)),
            quote: Quote::fromPayload($payload->quote ?? null, $metadata),
            snapshot: RouteSnapshot::fromPayload($payload->snapshot ?? null, $metadata),
            wire: $payload,
        );
    }
}
