<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Combines the submitted verification records and the order's updated requirements.
 */
final readonly class OrderVerificationSubmission
{
    /**
     * Retains the server's empty-list representation when no records were submitted.
     *
     * @param SubmittedVerifications|array{} $submitted
     * @param VerificationRequirements $requirements
     */
    public function __construct(public SubmittedVerifications|array $submitted, public VerificationRequirements $requirements)
    {
    }

    /**
     * Decodes a structured submission or the documented empty-list response.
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
        $submitted = $payload->value('submitted');

        return new self(
            $submitted === [] ? [] : SubmittedVerifications::fromPayload($submitted, $metadata),
            VerificationRequirements::fromPayload($payload->value('requirements'), $metadata),
        );
    }
}
