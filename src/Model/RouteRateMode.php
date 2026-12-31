<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\RateModes;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the fee for one rate choice before the customer requests a quote.
 * Keep the sign and any percentage suffix intact. The display preference
 * applies to this fee independently of the other mode's terms.
 *
 * @see ExchangeRouteRate
 * @see RouteCapabilitiesRate
 */
final readonly class RouteRateMode extends Record
{
    public ?string $fee;

    public bool $isDisplayed;

    /**
     * Distinguishes an explicitly unavailable fee from a missing field.
     * The parent map identifies this mode as fixed or floating.
     *
     * @param stdClass $raw
     * @throws ProtocolException For a partial fee record or unexpected fields.
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        RateModes::checkFields($raw, 'fee', 'is_displayed');
        $this->fee = Value::nullable($raw, 'fee', Value::text(...));
        $this->isDisplayed = Value::flag($raw->is_displayed ?? null);
    }
}
