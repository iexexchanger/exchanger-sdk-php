<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Separates an operation's route availability from the current key's authorization.
 *
 * The method, endpoint and scope are supplied by the server's current contract.
 */
final readonly class RouteCapabilityAction
{
    /**
     * Stores the operation's advertised permission and endpoint details.
     *
     * @param bool $available
     * @param bool|null $authorized
     * @param string $method
     * @param string $endpoint
     * @param string $scope
     * @param list<string> $requiredScopesAny
     */
    public function __construct(
        public bool $available,
        public ?bool $authorized,
        public string $method,
        public string $endpoint,
        public string $scope,
        public array $requiredScopesAny,
    ) {
    }

    /**
     * Reads the stable fields of one named route action.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $action = ExchangePayload::object($payload, $metadata);
        $scopes = $action->required_scopes_any ?? [];

        return new self(
            available: ExchangePayload::boolean($action->available ?? null, 'available', $metadata),
            authorized: ($action->authorized ?? null) === null
                ? null
                : ExchangePayload::boolean($action->authorized, 'authorized', $metadata),
            method: ExchangePayload::string($action->method ?? null, 'method', $metadata),
            endpoint: ExchangePayload::string($action->endpoint ?? null, 'endpoint', $metadata),
            scope: ExchangePayload::string($action->scope ?? null, 'scope', $metadata),
            requiredScopesAny: ExchangePayload::mapList(
                $scopes,
                $metadata,
                static fn (mixed $scope): string => ExchangePayload::string($scope, 'required_scopes_any', $metadata),
            ),
        );
    }
}
