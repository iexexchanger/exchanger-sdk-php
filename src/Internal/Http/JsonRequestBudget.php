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
     * Counts source strings, keys, and nodes before the encoder allocates output.
     * The final encoded length is checked separately because JSON escaping can
     * expand individual source bytes.
     *
     * @param array<array-key, mixed>|object $body
     * @param int $maxBytes
     * @return void
     *
     * @throws InvalidArgumentException If the body exceeds a budget or contains unsupported objects.
     */
    public static function assertWithinLimit(#[SensitiveParameter] array|object $body, int $maxBytes): void
    {
        if ($maxBytes < 1) {
            throw new InvalidArgumentException('The API JSON request size limit must be positive.');
        }

        /** @var list<array{mixed, int}> $pending */
        $pending = [[$body, 0]];
        $nodes = 1;
        $sourceBytes = 0;

        while ($pending !== []) {
            [$value, $depth] = array_pop($pending);
            if ($depth > self::MAX_DEPTH) {
                throw new InvalidArgumentException('The API JSON request exceeds the nesting limit.');
            }

            // A stdClass subclass can implement JsonSerializable and expand to
            // unrelated data after this walk. Only the native JSON object is safe.
            if (is_array($value) || ($value instanceof stdClass && get_class($value) === stdClass::class)) {
                $entries = is_array($value) ? $value : get_object_vars($value);
                foreach ($entries as $key => $child) {
                    if ($nodes >= self::MAX_NODES) {
                        throw new InvalidArgumentException('The API JSON request exceeds the structural node limit.');
                    }

                    self::charge((string) $key, $maxBytes, $sourceBytes);
                    $pending[] = [$child, $depth + 1];
                    $nodes++;
                }

                continue;
            }

            if (is_string($value)) {
                self::charge($value, $maxBytes, $sourceBytes);

                continue;
            }

            if (!is_int($value) && !is_float($value) && !is_bool($value) && $value !== null) {
                throw new InvalidArgumentException('The API JSON request accepts only arrays, standard objects, and scalar values.');
            }
        }
    }

    /**
     * Charges the source bytes without overflowing the remaining budget.
     *
     * @param string $value
     * @param int $maxBytes
     * @param int $usedBytes
     * @return void
     */
    private static function charge(#[SensitiveParameter] string $value, int $maxBytes, int &$usedBytes): void
    {
        $length = strlen($value);
        if ($length > $maxBytes - $usedBytes) {
            throw new InvalidArgumentException('The API JSON request exceeds the configured body size limit.');
        }

        $usedBytes += $length;
    }
}
