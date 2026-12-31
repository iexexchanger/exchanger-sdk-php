<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Groups identity answers and committed upload intents by published field key.
 * A field with multiple documents carries its own list of intent identifiers.
 */
final readonly class Identity extends Body
{
    /**
     * Uses explicit maps for both answer groups, including empty form sections.
     *
     * @param array<string, scalar|array<mixed>|null> $fields
     * @param array<string, list<string>> $fileIntentsByField
     *
     * @throws InputException If the form exceeds 80 fields, 30 document keys or ten unique intents per document key.
     */
    public function __construct(
        #[SensitiveParameter] array $fields = [],
        #[SensitiveParameter] array $fileIntentsByField = [],
    ) {
        $intents = Guard::map($fileIntentsByField, 30);
        foreach ($fileIntentsByField as $identifiers) {
            $unique = array_unique(Guard::strings($identifiers, 10));
            if (count($unique) !== count($identifiers)) {
                throw new InputException('Duplicate file intent in an identity field.');
            }
        }
        parent::__construct([
            'fields' => Guard::map($fields, 80),
            'file_intents_by_field' => $intents,
        ]);
    }
}
