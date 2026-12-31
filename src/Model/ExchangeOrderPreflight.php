<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Reports whether an order can be submitted with the current input.
 *
 * Inspect missing fields, validation issues and deferred checks before asking for
 * approval.
 *
 * @see Simulation
 * @see \IEXExchanger\Sdk\Resources\Exchange::preflight()
 */
final readonly class ExchangeOrderPreflight extends Record
{
    public PreflightChecks $checks;

    /**
     * @var list<ApiIssue>
     */
    public array $validationIssues;

    public bool $allowed;

    public bool $canCreateOrder;

    /**
     * @var list<MissingField>
     */
    public array $missingFields;

    /**
     * @var array<array-key, list<string>>
     */
    public array $validationErrors;

    public ExchangeQuote $quote;

    public ?OperationContract $operationContract;

    public ?VerificationRequirements $requirements;

    public RouteSnapshot $snapshot;

    /**
     * Reads allowed and can_create_order independently alongside the checks, quote and
     * snapshot.
     *
     * Structured issues become ApiIssue instances, while validation_errors preserves the
     * list of messages assigned to each field key.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->checks = PreflightChecks::decode($raw->checks ?? null);
        $this->validationIssues = Value::items($raw->validation_issues ?? null, ApiIssue::decode(...));
        $this->allowed = Value::flag($raw->allowed ?? null);
        $this->canCreateOrder = Value::flag($raw->can_create_order ?? null);
        $this->missingFields = Value::items($raw->missing_fields ?? null, MissingField::decode(...));
        $this->validationErrors = Value::entries($raw->validation_errors ?? null, Value::listOf(Value::text(...)));
        $this->quote = ExchangeQuote::decode($raw->quote ?? null);
        $this->operationContract = isset($raw->operation_contract) ? OperationContract::decode($raw->operation_contract) : null;
        $this->requirements = isset($raw->requirements) ? VerificationRequirements::decode($raw->requirements) : null;
        $this->snapshot = RouteSnapshot::decode($raw->snapshot ?? null);
        Value::sameId(
            $this->quote->route->id,
            $this->snapshot->routeId,
            $this->operationContract?->route?->id,
            $this->operationContract?->snapshot?->routeId,
            $this->requirements?->routeId,
        );
    }
}
