<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Combines the resolved direction with the current form rules and snapshot.
 *
 * Refresh this record when the selected currency pair changes.
 *
 * @see \IEXExchanger\Sdk\Resources\Catalog::details()
 * @see \IEXExchanger\Sdk\Resources\Catalog::pairDetails()
 * @see \IEXExchanger\Sdk\Resources\Catalog::resolve()
 */
final readonly class ExchangeRouteDetail extends Record
{
    public ExchangeRoute $route;

    public ?RouteOperation $operation;

    public ?RouteSnapshot $snapshot;

    public ?OperationContract $operationContract;

    public ?RouteEndpoints $contract;

    /**
     * Decodes the required route before reading its operation and snapshot projections.
     *
     * The contract field maps to RouteEndpoints, while operation_contract carries the
     * separate OperationContract model with the applicable rules.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->route = ExchangeRoute::decode($raw->route ?? null);
        $this->operation = isset($raw->operation) ? RouteOperation::decode($raw->operation) : null;
        $this->snapshot = isset($raw->snapshot) ? RouteSnapshot::decode($raw->snapshot) : null;
        $this->operationContract = isset($raw->operation_contract) ? OperationContract::decode($raw->operation_contract) : null;
        $this->contract = isset($raw->contract) ? RouteEndpoints::decode($raw->contract) : null;
        Value::sameId(
            $this->route->id,
            $this->snapshot?->routeId,
            $this->operationContract?->route?->id,
            $this->operationContract?->snapshot?->routeId,
        );
    }
}
