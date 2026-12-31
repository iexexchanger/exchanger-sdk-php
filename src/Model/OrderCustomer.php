<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Contains private contact and payment details supplied for an order.
 *
 * Restrict access to the customer and authorized operators.
 *
 * @see Order
 */
final readonly class OrderCustomer extends Record
{
    public ?string $email;

    public ?string $phone;

    public ?string $fromRequisite;

    public ?string $toRequisite;

    /**
     * Separates email and phone from the payment details associated with each side of
     * the exchange.
     *
     * Nullable from_requisite and to_requisite retain the submitted strings, including
     * any leading zeros.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->email = isset($raw->email) ? Value::text($raw->email) : null;
        $this->phone = isset($raw->phone) ? Value::text($raw->phone) : null;
        $this->fromRequisite = isset($raw->from_requisite) ? Value::text($raw->from_requisite) : null;
        $this->toRequisite = isset($raw->to_requisite) ? Value::text($raw->to_requisite) : null;
    }
}
