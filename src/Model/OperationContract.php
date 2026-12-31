<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Binds the resolved route and operation rules to the snapshot that was active when
 * the response was produced.
 *
 * Keep those values together.
 *
 * @see ExchangeOrderPreflight
 * @see ExchangeRouteDetail
 * @see RouteCapabilities
 */
final readonly class OperationContract extends Record
{
    public ?string $version;

    public ?ExchangeRoute $route;

    public ?RouteOperation $operation;

    public ?RouteSnapshot $snapshot;

    public ?OperationRules $contract;

    /**
     * Maps the route, operation and snapshot to their respective models whenever the
     * response supplies them.
     *
     * The nested contract is decoded as OperationRules so its form and pricing settings
     * stay distinct from the operation descriptor.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->version = isset($raw->version) ? Value::text($raw->version) : null;
        $this->route = isset($raw->route) ? ExchangeRoute::decode($raw->route) : null;
        $this->operation = isset($raw->operation) ? RouteOperation::decode($raw->operation) : null;
        $this->snapshot = isset($raw->snapshot) ? RouteSnapshot::decode($raw->snapshot) : null;
        $this->contract = isset($raw->contract) ? OperationRules::decode($raw->contract) : null;
    }
}
