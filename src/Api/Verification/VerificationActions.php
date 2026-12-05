<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports the current decision and the follow-up actions allowed by the server.
 */
final readonly class VerificationActions
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param VerificationStatus $status
     * @param bool $waitReview
     * @param bool $resubmitAfterReject
     */
    public function __construct(
        public VerificationStatus $status,
        public bool $waitReview,
        public bool $resubmitAfterReject,
    ) {
    }

    /**
     * Decodes the result without interpreting server-owned identifiers or presentation values.
     *
     * @internal
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            status: VerificationStatus::fromPayload($payload->value('status'), $metadata),
            waitReview: $payload->child('allowed_actions')->child('wait_review')->boolean('allowed'),
            resubmitAfterReject: $payload->child('allowed_actions')->child('resubmit_after_reject')->boolean('allowed'),
        );
    }
}
