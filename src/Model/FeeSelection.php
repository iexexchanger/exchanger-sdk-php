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
    /** @var 'single'|'multi' */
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
     * The group title and text can be null. Both keys are required, even
     * when the route offers no fee options.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->mode = Value::choice($raw->mode ?? null, ['single', 'multi']);
        $this->options = Value::items($raw->options ?? null, FeeOption::decode(...));
        $this->title = Value::nullable($raw, 'title', Value::text(...));
        $this->text = Value::nullable($raw, 'text', Value::text(...));
    }
}
