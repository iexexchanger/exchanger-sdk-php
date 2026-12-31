<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the fee choices presented by the route form.
 *
 * Respect its single or multiple selection mode when collecting customer input.
 *
 * @see RouteCapabilitiesRate
 */
final readonly class FeeSelection extends Record
{
    public string $mode;

    /**
     * @var list<FeeOption>
     */
    public array $options;

    public ?string $title;

    public ?string $text;

    /**
     * Constructs the route's list of FeeOption records under the supplied mode.
     *
     * The optional title and text belong to the entire selection group and remain
     * separate from each option's description.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->mode = Value::text($raw->mode ?? null);
        $this->options = Value::items($raw->options ?? null, FeeOption::decode(...));
        $this->title = isset($raw->title) ? Value::text($raw->title) : null;
        $this->text = isset($raw->text) ? Value::text($raw->text) : null;
    }
}
