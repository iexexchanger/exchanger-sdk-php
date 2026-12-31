<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Combines the identity, card and file requirements for a direction or order.
 *
 * Use these requirements to determine what can proceed before payment.
 *
 * @see ExchangeOrderPreflight
 * @see OrderActions
 * @see RouteCapabilities
 * @see VerificationResult
 */
final readonly class VerificationRequirements extends Record
{
    public ?int $routeId;

    public ?stdClass $order;

    public IdentityRequirements $identity;

    public CardRequirements $card;

    public ?stdClass $files;

    /**
     * Requires separate IdentityRequirements and CardRequirements objects for the
     * returned context.
     *
     * The route_id and order sections remain optional so the same decoder can handle
     * requirements before and after order creation.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->routeId = isset($raw->route_id) ? Value::integer($raw->route_id) : null;
        $this->order = isset($raw->order) ? Value::object($raw->order) : null;
        $this->identity = IdentityRequirements::decode($raw->identity ?? null);
        $this->card = CardRequirements::decode($raw->card ?? null);
        $this->files = isset($raw->files) ? Value::object($raw->files) : null;
    }
}
