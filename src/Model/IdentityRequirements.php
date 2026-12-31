<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Explains the account verification requirement for an order.
 *
 * A current submission can satisfy the rule or leave payment blocked pending review.
 *
 * @see VerificationRequirements
 */
final readonly class IdentityRequirements extends Record
{
    public bool $required;

    public ?string $mode;

    public ?string $description;

    public VerificationStatus $current;

    public ?string $createEndpoint;

    public ?bool $blocksPayment;

    public ?bool $canSubmit;

    public ?string $flow;

    /**
     * Decodes the current VerificationStatus alongside the required flag and optional
     * flow identifier.
     *
     * The independent blocks_payment and can_submit values retain null when the response
     * does not report either decision.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->required = Value::flag($raw->required ?? null);
        $this->mode = isset($raw->mode) ? Value::text($raw->mode) : null;
        $this->description = isset($raw->description) ? Value::text($raw->description) : null;
        $this->current = VerificationStatus::decode($raw->current ?? null);
        $this->createEndpoint = isset($raw->create_endpoint) ? Value::text($raw->create_endpoint) : null;
        $this->blocksPayment = isset($raw->blocks_payment) ? Value::flag($raw->blocks_payment) : null;
        $this->canSubmit = isset($raw->can_submit) ? Value::flag($raw->can_submit) : null;
        $this->flow = isset($raw->flow) ? Value::text($raw->flow) : null;
    }
}
