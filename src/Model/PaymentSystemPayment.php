<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Supplies the display name and logo for a payment method.
 *
 * Use its ID to distinguish providers sharing the same currency.
 *
 * @see PaymentSystem
 */
final readonly class PaymentSystemPayment extends Record
{
    public ?int $id;

    public ?string $name;

    public ?string $logo;

    public ?string $logoUrl;

    /**
     * Reads the provider ID and name separately from the two logo representations.
     *
     * The logo_url field retains the supplied address without constructing a URL from
     * the optional logo value.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = isset($raw->id) ? Value::integer($raw->id) : null;
        $this->name = isset($raw->name) ? Value::text($raw->name) : null;
        $this->logo = isset($raw->logo) ? Value::text($raw->logo) : null;
        $this->logoUrl = isset($raw->logo_url) ? Value::text($raw->logo_url) : null;
    }
}
