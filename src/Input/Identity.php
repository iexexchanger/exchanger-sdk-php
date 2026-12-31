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
     * Uses explicit maps for both answer groups, including empty form sections.
     *
     * @param array<string, scalar|array<mixed>|null> $fields
     * @param array<string, list<string>> $fileIntentsByField
     *
     * @throws InputException For invalid or reused UUIDs, more than 80 fields, 30 document keys or ten intents per key.
     */
    public function __construct(
        #[SensitiveParameter] array $fields = [],
        #[SensitiveParameter] array $fileIntentsByField = [],
    ) {
        $intents = Guard::map($fileIntentsByField, 30);
        Guard::uploadGroups($fileIntentsByField, 10);
        parent::__construct([
            'fields' => Guard::map($fields, 80),
            'file_intents_by_field' => $intents,
        ]);
    }
}
