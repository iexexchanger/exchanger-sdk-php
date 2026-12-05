<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;
use stdClass;

/**
 * Describes whether a card check applies and exposes additional-photo rules for the caller.
 */
final readonly class CardRule
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param bool $required
     * @param int|null $mode
     * @param string|null $description
     * @param stdClass|null $settings
     * @param CardPhotoRules|null $additionalPhotos
     * @param VerificationStatus $current
     * @param string $createEndpoint
     * @param bool|null $blocksPayment
     * @param bool|null $canSubmit
     */
    public function __construct(
        public bool $required,
        public ?int $mode,
        public ?string $description,
        public ?stdClass $settings,
        public ?CardPhotoRules $additionalPhotos,
        public VerificationStatus $current,
        public string $createEndpoint,
        public ?bool $blocksPayment,
        public ?bool $canSubmit,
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
            mode: $payload->nullableInteger('mode'),
            description: $payload->nullableString('description'),
            settings: $payload->nullableObject('settings'),
            additionalPhotos: $payload->value('additional_photos') === null
                ? null
                : CardPhotoRules::fromPayload($payload->value('additional_photos'), $metadata),
            current: VerificationStatus::fromPayload($payload->value('current'), $metadata),
            createEndpoint: $payload->string('create_endpoint'),
            blocksPayment: $payload->nullableBoolean('blocks_payment'),
            canSubmit: $payload->nullableBoolean('can_submit'),
        );
    }
}
