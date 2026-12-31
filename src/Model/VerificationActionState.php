<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Associates the current review state with the actions offered to the customer.
 *
 * Refresh it after a decision before presenting resubmission.
 *
 * @see \IEXExchanger\Sdk\Resources\Verification::cardActions()
 * @see \IEXExchanger\Sdk\Resources\Verification::identityActions()
 */
final readonly class VerificationActionState extends Record
{
    public VerificationStatus $status;

    public VerificationActions $allowedActions;

    /**
     * Combines the decoded VerificationStatus with the permissions supplied under
     * allowed_actions.
     *
     * The permissions section is required because a status label cannot establish which
     * actions the server currently permits.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->status = VerificationStatus::decode($raw->status ?? null);
        $this->allowedActions = VerificationActions::decode($raw->allowed_actions ?? null);
    }
}
