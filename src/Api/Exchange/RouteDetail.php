<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Contains the published operation contract and optional signed snapshot for a route.
 */
final readonly class RouteDetail
{
    /**
     * Stores the route and its server-defined operation details.
     *
     * @param ExchangeRoute $route
     * @param stdClass $operation
     * @param RouteSnapshot|null $snapshot
     * @param stdClass|null $operationContract
     * @param stdClass $contract
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public ExchangeRoute $route,
        public stdClass $operation,
        public ?RouteSnapshot $snapshot,
        public ?stdClass $operationContract,
        public stdClass $contract,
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
            route: ExchangeRoute::fromPayload($payload->route ?? null, $metadata),
            operation: ExchangePayload::object($payload->operation ?? null, $metadata),
            snapshot: ($payload->snapshot ?? null) === null ? null : RouteSnapshot::fromPayload($payload->snapshot ?? null, $metadata),
            operationContract: ExchangePayload::optionalObject($payload->operation_contract ?? null, $metadata),
            contract: ExchangePayload::object($payload->contract ?? null, $metadata),
            wire: $payload,
        );
    }
}
