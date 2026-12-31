<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Links an order to the identity and card checks initiated by its verification
 * request.
 *
 * Either check can be absent when only one was required.
 *
 * @see VerificationResult
 */
final readonly class VerificationSubmissions extends Record
{
    public ?IdentityVerification $identity;

    public ?CardVerification $card;

    /**
     * Decodes the identity and card sections independently using their respective
     * verification models.
     *
     * When only one check was submitted, the other property stays null instead of
     * receiving an empty verification record.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->identity = isset($raw->identity) ? IdentityVerification::decode($raw->identity) : null;
        $this->card = isset($raw->card) ? CardVerification::decode($raw->card) : null;
    }
}
