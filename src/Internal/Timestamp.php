<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

/**
 * Validates the date-time format used by API metadata and webhook events.
 * The SDK preserves the sender's offset and fractional precision so callers
 * can use the original text when correlating a response with an event.
 *
 * @internal
 */
final class Timestamp
{
    private const string PATTERN = '/\A(\d{4})-(\d{2})-(\d{2})[Tt]'
        .'(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d+)?'
        .'(?:[Zz]|[+-](?:[01]\d|2[0-3]):[0-5]\d)\z/';

    /**
     * Checks the offset and clock before validating the calendar day. A
     * permissive date parser can silently move February 30 into March.
     *
     * @param string $value Timestamp from a decoded JSON string.
     * @return bool Whether the original spelling represents a valid instant.
     */
    public static function valid(string $value): bool
    {
        return preg_match(self::PATTERN, $value, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
