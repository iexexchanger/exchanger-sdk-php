<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Reports which checks an order submission initiated and what requirements remain.
 *
 * An accepted submission may still be waiting for review.
 *
 * @see \IEXExchanger\Sdk\Resources\Verification::submit()
 */
final readonly class VerificationResult extends Record
{
    /**
     * @var VerificationSubmissions|array{}
     */
    public VerificationSubmissions|array $submitted;

    public VerificationRequirements $requirements;

    /**
     * Preserves the empty list representation of submitted and decodes an object as
     * VerificationSubmissions.
     *
     * The requirements section remains mandatory even when the response contains no
     * newly submitted checks.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->submitted = ($raw->submitted ?? null) === [] ? [] : VerificationSubmissions::decode($raw->submitted ?? null);
        $this->requirements = VerificationRequirements::decode($raw->requirements ?? null);
    }
}
