<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Reports the installation's signature policy and whether the current request
 * satisfied it.
 *
 * This projection contains no signing material.
 *
 * @see ApiTokenSummary
 */
final readonly class ApiTokenSummarySecurity extends Record
{
    public bool $hmacRequired;

    public bool $hmacVerified;

    public string $signatureAlgorithm;

    /**
     * Separates the hmac_required policy flag from the hmac_verified outcome of the
     * request.
     *
     * Both must be booleans even when the signature_algorithm string is present.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->hmacRequired = Value::flag($raw->hmac_required ?? null);
        $this->hmacVerified = Value::flag($raw->hmac_verified ?? null);
        $this->signatureAlgorithm = Value::text($raw->signature_algorithm ?? null);
    }
}
