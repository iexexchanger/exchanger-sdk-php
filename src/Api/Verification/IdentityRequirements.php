<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Reports the identity flow, current verification status, form definition, or provider handoff URL.
 */
final readonly class IdentityRequirements
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $mode
     * @param VerificationStatus $current
     * @param IdentityForm|null $form
     * @param string|null $handoffUrl
     */
    public function __construct(
        public string $mode,
        public VerificationStatus $current,
        public ?IdentityForm $form,
        public ?string $handoffUrl,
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
            mode: $payload->string('mode'),
            current: VerificationStatus::fromPayload($payload->value('current'), $metadata),
            form: $payload->value('form') === null ? null : IdentityForm::fromPayload($payload->value('form'), $metadata),
            handoffUrl: $payload->nullableString('handoff_url'),
        );
    }
}
