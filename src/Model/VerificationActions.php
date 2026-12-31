<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Separates waiting for a decision from resubmitting after a rejection.
 *
 * The receiver can enable the relevant form control by checking its individual
 * permission.
 *
 * @see VerificationActionState
 */
final readonly class VerificationActions extends Record
{
    public ActionPermission $waitReview;

    public ActionPermission $resubmitAfterReject;

    /**
     * Decodes wait_review and resubmit_after_reject as individual ActionPermission
     * objects.
     *
     * Each object must be present so a missing action cannot be mistaken for a denial
     * from the server.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->waitReview = ActionPermission::decode($raw->wait_review ?? null);
        $this->resubmitAfterReject = ActionPermission::decode($raw->resubmit_after_reject ?? null);
    }
}
