<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Lists the exchange directions that connect to this payment method.
 *
 * Choose the outgoing or incoming collection according to the customer's selection.
 *
 * @see PaymentSystem
 */
final readonly class PaymentSystemRoutes extends Record
{
    /**
     * @var list<RouteLink>|null
     */
    public ?array $giveTo;

    /**
     * @var list<RouteLink>|null
     */
    public ?array $receiveFrom;

    /**
     * Builds independent lists of RouteLink objects for give_to and receive_from.
     *
     * An omitted direction stays null while an empty list records that the server
     * returned no links in that direction.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->giveTo = isset($raw->give_to) ? Value::items($raw->give_to, RouteLink::decode(...)) : null;
        $this->receiveFrom = isset($raw->receive_from) ? Value::items($raw->receive_from, RouteLink::decode(...)) : null;
    }
}
