<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the currency and network on each side of an exchange.
 *
 * Use the outgoing network when collecting the recipient's address.
 *
 * @see PaymentSystem
 */
final readonly class PaymentSystemCodes extends Record
{
    public ?string $letter;

    public ?string $short;

    public ?string $networkIn;

    public ?string $networkOut;

    /**
     * Maps the optional letter and short codes alongside the two directional network
     * labels.
     *
     * A missing network_out stays null because the incoming network may differ from the
     * outgoing one.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->letter = isset($raw->letter) ? Value::text($raw->letter) : null;
        $this->short = isset($raw->short) ? Value::text($raw->short) : null;
        $this->networkIn = isset($raw->network_in) ? Value::text($raw->network_in) : null;
        $this->networkOut = isset($raw->network_out) ? Value::text($raw->network_out) : null;
    }
}
