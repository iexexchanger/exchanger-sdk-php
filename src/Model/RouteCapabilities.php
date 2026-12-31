<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Combines route limits, available operations, input requirements and upload rules.
 *
 * Check both availability and authorization before offering an action to the
 * customer.
 *
 * @see \IEXExchanger\Sdk\Resources\Catalog::capabilities()
 * @see \IEXExchanger\Sdk\Resources\Catalog::pairCapabilities()
 */
final readonly class RouteCapabilities extends Record
{
    public string $version;

    public int $routeId;

    public ?stdClass $status;

    /**
     * @var array<array-key, RouteCapabilityAction>
     */
    public array $actions;

    public ?stdClass $amounts;

    public ?RouteCapabilitiesRate $rate;

    /**
     * @var list<RouteCapabilityField>|null
     */
    public ?array $fields;

    public ?ExchangeDynamicFields $dynamicFields;

    public ?VerificationRequirements $requirements;

    public ?RouteCapabilitiesFiles $files;

    /**
     * @var array<array-key, string>
     */
    public array $endpoints;

    public RouteSnapshot $snapshot;

    public ?OperationContract $operationContract;

    /**
     * Indexes decoded RouteCapabilityAction objects by the operation names in actions
     * and keeps the endpoint names intact.
     *
     * A RouteSnapshot is required even when the server omits the optional
     * operation_contract section.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->version = Value::text($raw->version ?? null);
        $this->routeId = Value::integer($raw->route_id ?? null);
        $this->status = isset($raw->status) ? Value::object($raw->status) : null;
        $this->actions = Value::entries($raw->actions ?? null, RouteCapabilityAction::decode(...));
        $this->amounts = isset($raw->amounts) ? Value::object($raw->amounts) : null;
        $this->rate = isset($raw->rate) ? RouteCapabilitiesRate::decode($raw->rate) : null;
        $this->fields = isset($raw->fields) ? Value::items($raw->fields, RouteCapabilityField::decode(...)) : null;
        $this->dynamicFields = isset($raw->dynamic_fields) ? ExchangeDynamicFields::decode($raw->dynamic_fields) : null;
        $this->requirements = isset($raw->requirements) ? VerificationRequirements::decode($raw->requirements) : null;
        $this->files = isset($raw->files) ? RouteCapabilitiesFiles::decode($raw->files) : null;
        $this->endpoints = Value::entries($raw->endpoints ?? null, Value::text(...));
        $this->snapshot = RouteSnapshot::decode($raw->snapshot ?? null);
        $this->operationContract = isset($raw->operation_contract) ? OperationContract::decode($raw->operation_contract) : null;
        Value::sameId(
            $this->routeId,
            $this->snapshot->routeId,
            $this->operationContract?->route?->id,
            $this->operationContract?->snapshot?->routeId,
            $this->requirements?->routeId,
        );
    }
}
