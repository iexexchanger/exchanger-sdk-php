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
 * The catalog returns this record directly. Preflight and capabilities can
 * embed it when the caller needs to rebuild a draft from the current rules.
 *
 * @see ExchangeOrderPreflight
 * @see \IEXExchanger\Sdk\Resources\Catalog::resolve()
 * @see RouteCapabilities
 */
final readonly class OperationContract extends Record
{
    public string $version;

    public ExchangeRoute $route;

    public RouteOperation $operation;

    public RouteSnapshot $snapshot;

    public OperationRules $contract;

    /**
     * Requires a version, route, operation, snapshot and rules on every
     * projection. A snapshot issued for a different route cannot describe
     * the pricing or form selected by this contract.
     *
     * @param stdClass $raw
     * @throws ProtocolException If the contract is incomplete or its route IDs disagree.
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->version = Value::text($raw->version ?? null);
        if (trim($this->version) === '') {
            throw new ProtocolException('An operation contract requires a version.');
        }
        $this->route = ExchangeRoute::decode($raw->route ?? null);
        $this->operation = RouteOperation::decode($raw->operation ?? null);
        $this->snapshot = RouteSnapshot::decode($raw->snapshot ?? null);
        $this->contract = OperationRules::decode($raw->contract ?? null);
        Value::sameId($this->route->id, $this->snapshot->routeId);
    }
}
