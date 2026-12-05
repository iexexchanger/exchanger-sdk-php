<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Describes the operations, fields and verification requirements advertised for a route.
 *
 * Capabilities reflect the token that requested them and can change when the route changes.
 */
final readonly class RouteCapabilities
{
    /**
     * Stores the capability version, identifiers and complete advertised contract.
     *
     * @param string $version
     * @param int $routeId
     * @param array<string, RouteCapabilityAction> $actions Named server operations, including future additions.
     * @param array<string, string> $endpoints Named endpoint templates, including future additions.
     * @param RouteSnapshot $snapshot
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public string $version,
        public int $routeId,
        public array $actions,
        public array $endpoints,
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

        $actionFields = get_object_vars(ExchangePayload::object($payload->actions ?? null, $metadata));
        $actions = [];
        foreach ($actionFields as $name => $action) {
            if (! is_string($name)) {
                throw new ProtocolException('A route action name must be a string.', $metadata);
            }

            $actions[$name] = RouteCapabilityAction::fromPayload($action, $metadata);
        }

        $endpointFields = get_object_vars(ExchangePayload::object($payload->endpoints ?? null, $metadata));
        $endpoints = [];
        foreach ($endpointFields as $name => $endpoint) {
            if (! is_string($name)) {
                throw new ProtocolException('A route endpoint name must be a string.', $metadata);
            }

            $endpoints[$name] = ExchangePayload::string($endpoint, 'endpoints', $metadata);
        }

        return new self(
            version: ExchangePayload::string($payload->version ?? null, 'version', $metadata),
            routeId: ExchangePayload::integer($payload->route_id ?? null, 'route_id', $metadata),
            actions: $actions,
            endpoints: $endpoints,
            snapshot: RouteSnapshot::fromPayload($payload->snapshot ?? null, $metadata),
            wire: $payload,
        );
    }
}
