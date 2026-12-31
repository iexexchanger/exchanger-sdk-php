<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Separates configured deposit and withdrawal settings from current give and receive
 * availability.
 *
 * A configured method can have no usable routes.
 *
 * @see PaymentSystem
 */
final readonly class PaymentSystemCapabilities extends Record
{
    public ?bool $canGive;

    public ?bool $canReceive;

    public ?int $incomeEnabled;

    public ?int $outcomeEnabled;

    /**
     * Reads can_give and can_receive as booleans while preserving the integer settings
     * for income and outcome.
     *
     * Missing flags remain null so an unreported capability is distinguishable from an
     * explicit refusal.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->canGive = isset($raw->can_give) ? Value::flag($raw->can_give) : null;
        $this->canReceive = isset($raw->can_receive) ? Value::flag($raw->can_receive) : null;
        $this->incomeEnabled = isset($raw->income_enabled) ? Value::integer($raw->income_enabled) : null;
        $this->outcomeEnabled = isset($raw->outcome_enabled) ? Value::integer($raw->outcome_enabled) : null;
    }
}
