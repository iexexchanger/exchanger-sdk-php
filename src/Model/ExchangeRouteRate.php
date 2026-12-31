<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Lists the pricing modes offered by a direction.
 *
 * The default mode applies when the customer has made no explicit rate selection.
 *
 * @see ExchangeRoute
 */
final readonly class ExchangeRouteRate extends Record
{
    public ?string $type;

    public ?string $course;

    public ?bool $isTypeRate;

    public ?int $defaultTypeRate;

    /**
     * @var array<array-key, stdClass>|null
     */
    public ?array $modes;

    /**
     * Keeps the course string separate from the rate type and its integer
     * default_type_rate selector.
     *
     * When modes are present, each named entry must contain an object describing that
     * mode.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->type = isset($raw->type) ? Value::text($raw->type) : null;
        $this->course = isset($raw->course) ? Value::text($raw->course) : null;
        $this->isTypeRate = isset($raw->is_type_rate) ? Value::flag($raw->is_type_rate) : null;
        $this->defaultTypeRate = isset($raw->default_type_rate) ? Value::integer($raw->default_type_rate) : null;
        $this->modes = isset($raw->modes) ? Value::entries($raw->modes, Value::object(...)) : null;
    }
}
