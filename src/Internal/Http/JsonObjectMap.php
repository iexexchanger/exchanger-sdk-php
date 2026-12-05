<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use SensitiveParameter;
use stdClass;

/**
 * Preserves keyed request maps as JSON objects without copying unchecked input.
 *
 * @internal
 */
final class JsonObjectMap
{
    /**
     * Rejects oversized input before an array-to-object cast can allocate.
     *
     * @param array<array-key, mixed>|stdClass|null $map
     * @param int $maxBytes Maximum encoded bytes accepted by the pending request.
     * @return stdClass|null
     *
     * @throws \InvalidArgumentException If the converted map cannot fit the request budget.
     */
    public static function normalize(#[SensitiveParameter] array|stdClass|null $map, int $maxBytes): ?stdClass
    {
        if ($map === null) {
            return null;
        }

        // This walk bounds keys, values, and nodes before a numeric-key array
        // can be copied into a much larger object property table.
        JsonRequestBudget::assertObjectMapWithinLimit($map, $maxBytes);

        if ($map instanceof stdClass) {
            return $map;
        }

        return (object) $map;
    }
}
