<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Internal\Http\JsonObjectMap;
use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * Supplies the values and committed file intents for a published identity form.
 */
final readonly class IdentityVerificationCreateRequest implements JsonSerializable
{
    /**
     * Accepts schema-defined form values and optional legacy fields.
     *
     * @param array<string, string|int|float|bool|list<mixed>|null>|null $fields
     * @param array<string, list<string>>|null $fileIntentsByField
     * @param string|null $fullName
     * @param list<string>|null $fileIntents
     */
    public function __construct(
        #[SensitiveParameter] public ?array $fields = null,
        #[SensitiveParameter] public ?array $fileIntentsByField = null,
        #[SensitiveParameter] public ?string $fullName = null,
        #[SensitiveParameter] public ?array $fileIntents = null,
    ) {
    }

    /**
     * Writes keyed form values as JSON objects and file-intent collections as lists.
     *
     * @internal
     *
     * @param int $maxBytes Maximum encoded request bytes, used to bound field maps before conversion.
     * @return stdClass
     */
    public function toPayload(int $maxBytes = Config::DEFAULT_MAX_REQUEST_BODY_BYTES): stdClass
    {
        return (object) array_filter([
            'fields' => JsonObjectMap::normalize($this->fields, $maxBytes),
            'file_intents_by_field' => JsonObjectMap::normalize($this->fileIntentsByField, $maxBytes),
            'full_name' => $this->fullName,
            'file_intents' => $this->fileIntents,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Reports form shape without exposing names, values, or file references.
     *
     * @return array{fieldsCount: int, fileIntentFieldsCount: int, hasFullName: bool, fileIntentsCount: int}
     */
    public function __debugInfo(): array
    {
        return [
            'fieldsCount' => count($this->fields ?? []),
            'fileIntentFieldsCount' => count($this->fileIntentsByField ?? []),
            'hasFullName' => $this->fullName !== null,
            'fileIntentsCount' => count($this->fileIntents ?? []),
        ];
    }

    /**
     * Uses the redacted diagnostic shape for generic JSON serialization.
     *
     * @return array{fieldsCount: int, fileIntentFieldsCount: int, hasFullName: bool, fileIntentsCount: int}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
