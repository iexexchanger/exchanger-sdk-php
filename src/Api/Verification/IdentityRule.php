<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes whether an identity check applies to a route or an existing order.
 */
final readonly class IdentityRule
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param bool $required
     * @param string|null $mode
     * @param string|null $description
     * @param VerificationStatus $current
     * @param string $createEndpoint
     * @param bool|null $blocksPayment
     * @param bool|null $canSubmit
     * @param string|null $flow
     */
    public function __construct(
        public bool $required,
        public ?string $mode,
        public ?string $description,
        public VerificationStatus $current,
        public string $createEndpoint,
        public ?bool $blocksPayment,
        public ?bool $canSubmit,
        public ?string $flow,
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
            required: $payload->boolean('required'),
            mode: $payload->nullableString('mode'),
            description: $payload->nullableString('description'),
            current: VerificationStatus::fromPayload($payload->value('current'), $metadata),
            createEndpoint: $payload->string('create_endpoint'),
            blocksPayment: $payload->nullableBoolean('blocks_payment'),
            canSubmit: $payload->nullableBoolean('can_submit'),
            flow: $payload->nullableString('flow'),
        );
    }
}
