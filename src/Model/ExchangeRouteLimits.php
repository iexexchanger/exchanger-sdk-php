<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Bounds the permitted amounts on both sides of a route.
 *
 * Each limit uses the currency and precision of its own side.
 *
 * @see ExchangeRoute
 */
final readonly class ExchangeRouteLimits extends Record
{
    public ?string $minGive;

    public ?string $maxGive;

    public ?string $minReceive;

    public ?string $maxReceive;

    /**
     * Reads the minimum and maximum for each of the give and receive amounts
     * independently.
     *
     * An omitted bound remains null so a partial range cannot turn into a zero-valued
     * restriction.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->minGive = isset($raw->min_give) ? Value::text($raw->min_give) : null;
        $this->maxGive = isset($raw->max_give) ? Value::text($raw->max_give) : null;
        $this->minReceive = isset($raw->min_receive) ? Value::text($raw->min_receive) : null;
        $this->maxReceive = isset($raw->max_receive) ? Value::text($raw->max_receive) : null;
    }
}
