<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Groups identity answers and committed upload intents by published field key.
 * Each field carries its own list of upload UUIDs. An intent can be used once
 * across the entire submission.
 */
final readonly class Identity extends Body
{
    /**
     * Supply answers, document groups or both. Each section is serialized as
     * a JSON object so a form with only documents can keep an empty answer map.
     *
     * @param array<string, scalar|array<mixed>|null> $fields
     * @param array<string, list<string>> $fileIntentsByField
     *
     * @throws InputException For an empty submission, invalid or reused UUIDs,
     *                        more than 80 fields, 30 document keys or ten intents per key.
     */
    public function __construct(
        #[SensitiveParameter] array $fields = [],
        #[SensitiveParameter] array $fileIntentsByField = [],
    ) {
        if ($fields === [] && $fileIntentsByField === []) {
            throw new InputException('Supply at least one answer or document field.');
        }

        $intents = Guard::map($fileIntentsByField, 30);
        Guard::uploadGroups($fileIntentsByField, 10);
        parent::__construct([
            'fields' => Guard::map($fields, 80),
            'file_intents_by_field' => $intents,
        ]);
    }
}
