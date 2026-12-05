<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use InvalidArgumentException;

/**
 * Encodes parameters with the same RFC 3986 bracket notation as the v2 gateway.
 *
 * @internal
 */
final class CanonicalQuery
{
    /**
     * Sorts encoded pairs bytewise while retaining explicit array indices.
     * Null parameters and empty arrays have no wire representation.
     *
     * @param array<array-key, mixed> $query
     * @return string
     *
     * @throws InvalidArgumentException If a key or value cannot round-trip through PHP query parsing.
     */
    public static function encode(array $query): string
    {
        $pairs = [];
        self::append($pairs, $query);
        sort($pairs, SORT_STRING);

        return implode('&', $pairs);
    }

    /**
     * Flattens nested filters and lists into encoded name-value pairs.
     *
     * @param list<string> $pairs
     * @param array<array-key, mixed> $parameters
     * @param string $prefix
     * @param int $depth
     * @return void
     */
    private static function append(array &$pairs, array $parameters, string $prefix = '', int $depth = 0): void
    {
        if ($depth > 64) {
            throw new InvalidArgumentException('The API query exceeds the supported nesting depth.');
        }

        foreach ($parameters as $key => $value) {
            if ($value === null) {
                continue;
            }

            $segment = (string) $key;
            if ($segment === '' || strpbrk($segment, "\0[]") !== false || ($prefix === '' && strpbrk($segment, ' .') !== false)) {
                throw new InvalidArgumentException('Supply simple parameter names and use nested arrays for bracketed query parameters.');
            }

            $name = $prefix === '' ? $segment : $prefix.'['.$segment.']';
            if (is_array($value)) {
                self::append($pairs, $value, $name, $depth + 1);

                continue;
            }

            if (!is_scalar($value) || (is_float($value) && !is_finite($value))) {
                throw new InvalidArgumentException('The API query contains an unsupported parameter value.');
            }

            $wireValue = is_bool($value) ? (string) (int) $value : (string) $value;
            $pairs[] = rawurlencode($name).'='.rawurlencode($wireValue);
        }
    }
}
