<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes one configured status, its presentation and whether it permits further
 * actions.
 *
 * Installations may publish different status sets.
 *
 * @see \IEXExchanger\Sdk\Resources\History::publicStatuses()
 * @see \IEXExchanger\Sdk\Resources\History::statuses()
 */
final readonly class OrderStatusDictionaryItem extends Record
{
    public int $id;

    public string $key;

    public string $name;

    public bool $isFinal;

    public bool $isPaymentFlow;

    public bool $isProblem;

    public ?string $color;

    public ?string $class;

    public bool $allowsOperatorActions;

    public int $sorting;

    /**
     * Validates the status classifications alongside an integer sorting position and the
     * allows_operator_actions decision.
     *
     * Both color and class keys are required but can be null when the installation
     * provides no styling.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->key = Value::text($raw->key ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->isFinal = Value::flag($raw->is_final ?? null);
        $this->isPaymentFlow = Value::flag($raw->is_payment_flow ?? null);
        $this->isProblem = Value::flag($raw->is_problem ?? null);
        $this->color = Value::nullable($raw, 'color', Value::text(...));
        $this->class = Value::nullable($raw, 'class', Value::text(...));
        $this->allowsOperatorActions = Value::flag($raw->allows_operator_actions ?? null);
        $this->sorting = Value::integer($raw->sorting ?? null);
    }
}
