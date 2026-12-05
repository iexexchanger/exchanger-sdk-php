<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use stdClass;

/**
 * Supplies the values and committed file intents for a published identity form.
 */
final readonly class IdentityVerificationCreateRequest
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
        public ?array $fields = null,
        public ?array $fileIntentsByField = null,
        public ?string $fullName = null,
        public ?array $fileIntents = null,
    ) {
    }

    /**
     * Writes keyed form values as JSON objects and file-intent collections as lists.
     *
     * @internal
     *
     * @return stdClass
     */
    public function toPayload(): stdClass
    {
        return (object) array_filter([
            'fields' => $this->fields === null ? null : (object) $this->fields,
            'file_intents_by_field' => $this->fileIntentsByField === null ? null : (object) $this->fileIntentsByField,
            'full_name' => $this->fullName,
            'file_intents' => $this->fileIntents,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
