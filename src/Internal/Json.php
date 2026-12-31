<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Exception\InputException;
use JsonException;
use SensitiveParameter;
use stdClass;

/**
 * Validates plain JSON structures before allocating encoded request bodies.
 * A separate scan caps punctuation outside strings before decoding remote data.
 * The encoder accepts only inert PHP values so validation cannot trigger a custom
 * serializer or cause the size estimate to diverge from the actual request.
 *
 * @internal
 */
final class Json
{
    private const int FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    private const int MAX_NODES = 50_000;

    /**
     * Detaches the input from caller-owned objects and PHP references without
     * converting numeric keys, associative arrays or exact strings through JSON.
     * Bound the copy before descending into repeated or cyclic form sections.
     *
     * @template TKey of array-key
     * @param array<TKey, mixed> $fields Form or nested members to freeze or export.
     * @param int $nodes Remaining value budget shared across nested objects and lists.
     * @param int $depth Number of enclosing containers, excluding this one.
     * @return array<TKey, mixed> Independent values for storage or explicit inspection.
     *
     * @throws InputException For unsupported objects, hidden keys or excessive nesting or size.
     */
    public static function copyFields(
        #[SensitiveParameter] array $fields,
        int &$nodes = self::MAX_NODES - 1,
        int $depth = 0,
    ): array {
        $nodes -= count($fields);
        if ($nodes < 0 || $depth >= 63) {
            throw new InputException('The request exceeds the structural node limit.');
        }

        $copy = [];
        foreach ($fields as $key => $value) {
            // PHP hides properties prefixed by a NUL byte when encoding an object.
            if (is_string($key) && str_starts_with($key, "\0")) {
                throw new InputException('The field name cannot be represented as an object property.');
            }
            if (is_array($value)) {
                $copy[$key] = self::copyFields($value, $nodes, $depth + 1);
            } elseif ($value instanceof stdClass && $value::class === stdClass::class) {
                $copy[$key] = (object) self::copyFields((array) $value, $nodes, $depth + 1);
            } elseif (is_scalar($value) || $value === null) {
                $copy[$key] = $value;
            } else {
                throw new InputException('Use JSON scalars, arrays and standard objects only.');
            }
        }

        return $copy;
    }

    /**
     * Encodes an object at the root. Nested lists and objects keep their exact shape.
     * Custom serializers are rejected to keep size checks and emitted bytes consistent.
     *
     * @param array<array-key, mixed> $input Root fields, including any explicitly empty objects.
     * @param int $maxBytes Upper bound including separators, escaped names and string quotes.
     * @return string UTF-8 JSON suitable for persistence and subsequent byte-exact replay.
     *
     * @throws InputException If the encoded size, shape or complexity is unacceptable.
     */
    public static function encode(#[SensitiveParameter] array $input, int $maxBytes = Configuration::DEFAULT_MAX_REQUEST_BODY_BYTES): string
    {
        $nodes = self::MAX_NODES;
        try {
            self::measure($input, $maxBytes, $nodes, 0);

            return json_encode((object) $input, self::FLAGS, 64);
        } catch (JsonException) {
            throw new InputException('The request cannot be represented as JSON.');
        }
    }

    /**
     * Checks caller-saved bytes without modifying spacing, escaping or number tokens.
     * A saved write must use an object root and fit both the byte and structural
     * limits before a resource method can inspect its fields.
     *
     * @param string $bytes Original JSON to send verbatim.
     * @param int $maxBytes The active session's request limit.
     * @param int|null $fieldCount Number of object members before decoding collapses duplicate names.
     * @param-out int $fieldCount
     * @return void
     *
     * @throws InputException For invalid JSON, a non-object root or a limit violation.
     */
    public static function validateObject(#[SensitiveParameter] string $bytes, int $maxBytes, ?int &$fieldCount = null): void
    {
        if (strlen($bytes) > $maxBytes) {
            throw new InputException('The JSON request exceeds the body size limit.');
        }
        $start = strspn($bytes, " \t\r\n");
        if (($bytes[$start] ?? '') !== '{' || !self::withinTokens($bytes, 100_000, $fieldCount) || !json_validate($bytes, 64)) {
            throw new InputException('A bounded JSON object is required.');
        }
    }

    /**
     * Counts delimiters only outside quoted strings. The JSON parser validates
     * actual grammar after this allocation-independent scan. Skipping escaped
     * characters keeps quoted braces and punctuation out of the token count.
     *
     * @param string $bytes Incoming JSON before decoding.
     * @param int $remaining Allowed count of structural delimiters.
     * @param int|null $fieldCount Object member separators encountered outside strings.
     * @param-out int $fieldCount
     * @return bool False as soon as an unquoted delimiter exceeds the budget.
     */
    public static function withinTokens(#[SensitiveParameter] string $bytes, int $remaining, ?int &$fieldCount = null): bool
    {
        $fieldCount = 0;
        $length = strlen($bytes);
        $quoted = false;
        for ($offset = 0; $offset < $length; $offset++) {
            $offset += strcspn($bytes, $quoted ? '"\\' : '"{}[],:', $offset);
            if ($offset === $length) {
                break;
            }
            if ($bytes[$offset] === '"') {
                $quoted = !$quoted;
            } elseif ($quoted) {
                $offset++;
            } elseif (--$remaining < 0) {
                return false;
            } elseif ($bytes[$offset] === ':') {
                $fieldCount++;
            }
        }

        return true;
    }

    /**
     * Counts the members retained by the native decoder, including nested objects
     * inside lists. Each valid member has one unquoted colon in the original JSON.
     * A lower decoded count means an equivalent name overwrote an earlier member,
     * even if one name was escaped. Only use this on depth-limited decoded data.
     *
     * @param mixed $value Result of decoding a complete document with object mode enabled.
     * @return int Number of surviving object fields across the document.
     */
    public static function fieldCount(#[SensitiveParameter] mixed $value): int
    {
        if (!is_array($value) && !$value instanceof stdClass) {
            return 0;
        }

        $members = (array) $value;
        $count = $value instanceof stdClass ? count($members) : 0;
        foreach ($members as $child) {
            if (is_array($child) || $child instanceof stdClass) {
                $count += self::fieldCount($child);
            }
        }

        return $count;
    }

    /**
     * Charges keys, framing, values and separators before materializing any wide object.
     * Depth and node limits also stop cyclic references in caller-owned structures.
     *
     * @param mixed $value An untrusted node in the input document.
     * @param int $remaining Remaining byte allowance shared by all sibling values.
     * @param int $nodes Remaining node allowance across the complete document.
     * @param int $depth Root-relative depth used to bound recursion.
     * @return void
     *
     * @throws InputException For unsupported values, excessive nesting or an exhausted budget.
     * @throws JsonException If a numeric value cannot be encoded.
     */
    private static function measure(
        #[SensitiveParameter] mixed $value,
        int &$remaining,
        int &$nodes,
        int $depth,
    ): void {
        if (--$nodes < 0 || $depth >= 64) {
            throw new InputException('The request exceeds the structural node limit.');
        }
        if (is_array($value) || $value instanceof stdClass && $value::class === stdClass::class) {
            if (is_array($value) && count($value) > $nodes) {
                throw new InputException('The request exceeds the structural node limit.');
            }
            $map = $depth === 0 || !is_array($value) || !array_is_list($value);
            $remaining -= 2;
            $first = true;
            foreach ((array) $value as $name => $element) {
                if (!$first) {
                    $remaining--;
                }
                if ($map) {
                    $remaining -= 1 + self::stringBytes((string) $name, $remaining);
                }
                self::measure($element, $remaining, $nodes, $depth + 1);
                $first = false;
            }
        } elseif (is_string($value)) {
            $remaining -= self::stringBytes($value, $remaining);
        } elseif ($value === null || is_scalar($value)) {
            $remaining -= strlen(json_encode($value, self::FLAGS));
        } else {
            throw new InputException('Use JSON scalars, arrays and standard objects only.');
        }
        if ($remaining < 0) {
            throw new InputException('The JSON request exceeds the body size limit.');
        }
    }

    /**
     * Accounts for short escapes, Unicode line separators and six-byte control escapes
     * without allocating the expanded string. UTF-8 validity is checked by the
     * encoder after the complete tree fits the caller's budget.
     *
     * @param string $value UTF-8 text before JSON escaping.
     * @param int $remaining Budget still available for this string and its quotes.
     * @return int Exact encoded byte count for a valid string, including both quotes.
     *
     * @throws InputException If even the unescaped string cannot fit.
     */
    private static function stringBytes(#[SensitiveParameter] string $value, int $remaining): int
    {
        $size = strlen($value) + 2;
        if ($size > $remaining) {
            throw new InputException('The JSON request exceeds the body size limit.');
        }
        $counts = count_chars($value);
        $size += $counts[34] + $counts[92];
        for ($code = 0; $code < 32; $code++) {
            $size += $counts[$code] * (in_array($code, [8, 9, 10, 12, 13], true) ? 1 : 5);
        }

        return $size + 3 * (substr_count($value, "\u{2028}") + substr_count($value, "\u{2029}"));
    }
}
