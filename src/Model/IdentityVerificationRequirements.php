<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Selects the verification flow for this installation.
 *
 * Depending on its mode, the customer may need a hosted handoff or a local
 * submission.
 *
 * @see \IEXExchanger\Sdk\Resources\Verification::identityForm()
 */
final readonly class IdentityVerificationRequirements extends Record
{
    public string $mode;

    public VerificationStatus $current;

    public ?IdentityVerificationForm $form;

    public ?string $handoffUrl;

    /**
     * Reads the flow mode and current verification status before decoding the available
     * submission channels.
     *
     * Both form and handoff_url must be present, with null allowed for a channel the
     * response does not supply.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->mode = Value::text($raw->mode ?? null);
        $this->current = VerificationStatus::decode($raw->current ?? null);
        $this->form = Value::nullable($raw, 'form', IdentityVerificationForm::decode(...));
        $this->handoffUrl = Value::nullable($raw, 'handoff_url', Value::text(...));
    }
}
