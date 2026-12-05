<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use InvalidArgumentException;
use SensitiveParameter;
use stdClass;

/**
 * Bounds structured JSON before encoding can create a much larger string.
 *
 * Only arrays, standard JSON objects, and scalar leaves are accepted. Custom
 * object serializers can expand unpredictably or return a different value on
 * each call, so callers must encode those explicitly and use the raw JSON path.
 *
 * @internal
 */
final class JsonRequestBudget
{
    private const int MAX_NODES = 50_000;

    private const int MAX_DEPTH = 64;

    /**
     * Counts the serialized bytes of standard JSON values before encoding.
     * The final encoded length is still checked by the caller as a safeguard
     * against future changes to the encoder's flags or number formatting.
     *
     * @param array<array-key, mixed>|object $body
     * @param int $maxBytes
     * @return void
     *
     * @throws InvalidArgumentException If the body exceeds a budget or contains unsupported objects.
     */
    public static function assertWithinLimit(#[SensitiveParameter] array|object $body, int $maxBytes): void
    {
        self::assertValueWithinLimit($body, $maxBytes, false);
    }

    /**
     * Counts a keyed map as an object before its array-to-object conversion.
     *
     * Numeric PHP keys remain object member names on the wire. Nested arrays
     * retain their ordinary JSON list or object representation.
     *
     * @param array<array-key, mixed>|stdClass $map
     * @param int $maxBytes
     * @return void
     *
     * @throws InvalidArgumentException If the converted map exceeds a budget.
     */
    public static function assertObjectMapWithinLimit(#[SensitiveParameter] array|stdClass $map, int $maxBytes): void
    {
        self::assertValueWithinLimit($map, $maxBytes, true);
    }

    /**
     * Walks values without materializing their encoded representation.
     *
     * @param array<array-key, mixed>|object $body
     * @param int $maxBytes
     * @param bool $rootIsObject Whether the root array will be cast to an object.
     * @return void
     */
    private static function assertValueWithinLimit(#[SensitiveParameter] array|object $body, int $maxBytes, bool $rootIsObject): void
    {
        if ($maxBytes < 1) {
            throw new InvalidArgumentException('The API JSON request size limit must be positive.');
        }

        /** @var list<array{mixed, int, bool}> $pending */
        $pending = [[$body, 0, $rootIsObject]];
        $nodes = 1;
        $encodedBytes = 0;

        while ($pending !== []) {
            [$value, $depth, $asObject] = array_pop($pending);
            if ($depth > self::MAX_DEPTH) {
                throw new InvalidArgumentException('The API JSON request exceeds the nesting limit.');
            }

            // A stdClass subclass can implement JsonSerializable and expand to
            // unrelated data after this walk. Only the native JSON object is safe.
            if (is_array($value) || ($value instanceof stdClass && get_class($value) === stdClass::class)) {
                $entries = is_array($value) ? $value : get_object_vars($value);
                $isList = !$asObject && is_array($value) && array_is_list($value);
                self::charge(2, $maxBytes, $encodedBytes);
                $first = true;

                foreach ($entries as $key => $child) {
                    if ($nodes >= self::MAX_NODES) {
                        throw new InvalidArgumentException('The API JSON request exceeds the structural node limit.');
                    }

                    if (!$first) {
                        self::charge(1, $maxBytes, $encodedBytes);
                    }
                    $first = false;

                    if (!$isList) {
                        self::chargeString((string) $key, $maxBytes, $encodedBytes);
                        self::charge(1, $maxBytes, $encodedBytes);
                    }

                    $pending[] = [$child, $depth + 1, false];
                    $nodes++;
                }

                continue;
            }

            if (is_string($value)) {
                self::chargeString($value, $maxBytes, $encodedBytes);

                continue;
            }

            if (is_int($value) || is_float($value) || is_bool($value) || $value === null) {
                try {
                    $scalar = json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
                } catch (\JsonException) {
                    throw new InvalidArgumentException('The API JSON request contains a non-JSON scalar.');
                }

                self::charge(strlen($scalar), $maxBytes, $encodedBytes);

                continue;
            }

            throw new InvalidArgumentException('The API JSON request accepts only arrays, standard objects, and scalar values.');
        }
    }

    /**
     * Counts JSON quotes and escapes without creating an expanded copy.
     *
     * JSON_UNESCAPED_UNICODE preserves ordinary UTF-8, while U+2028 and U+2029
     * remain six-byte escapes unless JSON_UNESCAPED_LINE_TERMINATORS is set.
     *
     * @param string $value
     * @param int $maxBytes
     * @param int $usedBytes
     * @return void
     */
    private static function chargeString(#[SensitiveParameter] string $value, int $maxBytes, int &$usedBytes): void
    {
        $length = strlen($value);
        $remaining = $maxBytes - $usedBytes;
        if ($remaining < 2 || $length > $remaining - 2) {
            throw new InvalidArgumentException('The API JSON request exceeds the configured body size limit.');
        }

        $encodedLength = $length + 2;
        for ($index = 0; $index < $length; $index++) {
            $byte = ord($value[$index]);
            $extra = 0;

            if ($byte === 0x22 || $byte === 0x5c || in_array($byte, [0x08, 0x09, 0x0a, 0x0c, 0x0d], true)) {
                $extra = 1;
            } elseif ($byte < 0x20) {
                $extra = 5;
            } elseif (
                $byte === 0xe2
                && $index + 2 < $length
                && ord($value[$index + 1]) === 0x80
                && in_array(ord($value[$index + 2]), [0xa8, 0xa9], true)
            ) {
                $extra = 3;
                $index += 2;
            }

            if ($extra > $remaining - $encodedLength) {
                throw new InvalidArgumentException('The API JSON request exceeds the configured body size limit.');
            }
            $encodedLength += $extra;
        }

        $usedBytes += $encodedLength;
    }

    /**
     * Adds structural or scalar bytes without exceeding the request budget.
     *
     * @param int $bytes
     * @param int $maxBytes
     * @param int $usedBytes
     * @return void
     */
    private static function charge(int $bytes, int $maxBytes, int &$usedBytes): void
    {
        if ($bytes > $maxBytes - $usedBytes) {
            throw new InvalidArgumentException('The API JSON request exceeds the configured body size limit.');
        }

        $usedBytes += $bytes;
    }
}
