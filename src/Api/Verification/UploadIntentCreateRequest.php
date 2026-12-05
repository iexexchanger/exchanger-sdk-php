<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use InvalidArgumentException;
use JsonSerializable;
use SensitiveParameter;

/**
 * Requests a short-lived upload intent scoped to a verification purpose and optional resource.
 */
final readonly class UploadIntentCreateRequest implements JsonSerializable
{
    /**
     * Specifies the intended document and client-requested constraints.
     * The installation may advertise a narrower set of accepted file types and sizes.
     *
     * @param string $purpose
     * @param string|null $resourceType
     * @param string|null $resourceId
     * @param string|null $fieldKey
     * @param list<string>|null $allowedExtensions
     * @param int|null $maxBytes
     *
     * @throws InvalidArgumentException If the upload purpose is unknown to this contract.
     */
    public function __construct(
        public string $purpose,
        #[SensitiveParameter] public ?string $resourceType = null,
        #[SensitiveParameter] public ?string $resourceId = null,
        #[SensitiveParameter] public ?string $fieldKey = null,
        #[SensitiveParameter] public ?array $allowedExtensions = null,
        public ?int $maxBytes = null,
    ) {
        if (! in_array($purpose, ['identity_verification', 'card_verification'], true)) {
            throw new InvalidArgumentException('An upload intent must specify identity or card verification.');
        }
    }

    /**
     * Builds the intent body while leaving unset restrictions to the installation.
     *
     * @internal
     *
     * @return array<string, string|int|list<string>>
     */
    public function toPayload(): array
    {
        return array_filter([
            'purpose' => $this->purpose,
            'resource_type' => $this->resourceType,
            'resource_id' => $this->resourceId,
            'field_key' => $this->fieldKey,
            'allowed_extensions' => $this->allowedExtensions,
            'max_bytes' => $this->maxBytes,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Keeps scoped resource identifiers out of ordinary object diagnostics.
     *
     * @return array{purpose: string, hasResourceId: bool, hasFieldKey: bool, maxBytes: int|null}
     */
    public function __debugInfo(): array
    {
        return [
            'purpose' => $this->purpose,
            'hasResourceId' => $this->resourceId !== null,
            'hasFieldKey' => $this->fieldKey !== null,
            'maxBytes' => $this->maxBytes,
        ];
    }

    /**
     * Uses the redacted diagnostic shape for generic JSON serialization.
     *
     * @return array{purpose: string, hasResourceId: bool, hasFieldKey: bool, maxBytes: int|null}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
