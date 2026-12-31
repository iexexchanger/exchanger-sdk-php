<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Lists the actions and transitions offered for an order's current state.
 *
 * Refresh after a mutation because eligibility may have changed.
 *
 * @see \IEXExchanger\Sdk\Resources\Orders::actions()
 */
final readonly class OrderActions extends Record
{
    public stdClass $status;

    /**
     * @var array<array-key, OrderAction>
     */
    public array $allowedActions;

    /**
     * @var list<OrderTransition>|null
     */
    public ?array $transitions;

    public ?VerificationRequirements $requirements;

    /**
     * Preserves the action names as keys while converting their values to OrderAction
     * instances.
     *
     * The optional transitions list is decoded separately because destination states and
     * callable actions have different fields.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->status = Value::object($raw->status ?? null);
        $this->allowedActions = Value::entries($raw->allowed_actions ?? null, OrderAction::decode(...));
        $this->transitions = isset($raw->transitions) ? Value::items($raw->transitions, OrderTransition::decode(...)) : null;
        $this->requirements = isset($raw->requirements) ? VerificationRequirements::decode($raw->requirements) : null;
    }
}
