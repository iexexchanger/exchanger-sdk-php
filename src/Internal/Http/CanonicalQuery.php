<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use InvalidArgumentException;
use SensitiveParameter;

/**
 * Encodes parameters with the same RFC 3986 bracket notation as the v2 gateway.
 *
 * @internal
 */
final class CanonicalQuery
{
    private const int MAX_PAIRS = 1_024;

    private const int MAX_ENCODED_BYTES = 65_536;

    private const int MAX_VISITED_NODES = 65_536;

    private const int MAX_CONSTRUCTED_NAME_BYTES = 4_194_304;

    /**
     * Sorts encoded pairs bytewise while retaining explicit array indices.
     * Null parameters and empty arrays have no wire representation.
     *
     * @param array<array-key, mixed> $query
     * @return string
     *
     * @throws InvalidArgumentException If a key or value cannot round-trip through PHP query parsing.
     */
    public static function encode(#[SensitiveParameter] array $query): string
    {
        $pairs = [];
        $encodedBytes = 0;
        $visitedNodes = 0;
        $constructedNameBytes = 0;
        self::append($pairs, $query, $encodedBytes, $visitedNodes, $constructedNameBytes);
        sort($pairs, SORT_STRING);

        return implode('&', $pairs);
    }

    /**
     * Flattens nested filters and lists into encoded name-value pairs.
     *
     * @param list<string> $pairs
     * @param array<array-key, mixed> $parameters
     * @param int $encodedBytes Total pair and separator bytes accepted so far.
     * @param int $visitedNodes Total array entries visited, including omitted values.
     * @param int $constructedNameBytes Total intermediate path bytes created so far.
     * @param string $prefix
     * @param int $depth
     * @return void
     */
    private static function append(
        #[SensitiveParameter] array &$pairs,
        #[SensitiveParameter] array $parameters,
        int &$encodedBytes,
        int &$visitedNodes,
        int &$constructedNameBytes,
        string $prefix = '',
        int $depth = 0,
    ): void {
        if ($depth > 64) {
            throw new InvalidArgumentException('The API query exceeds the supported nesting depth.');
        }

        // Count every supplied entry before omission. Otherwise a broad tree of
        // nulls or empty arrays could bypass the wire-size and pair limits.
        if (count($parameters) > self::MAX_VISITED_NODES - $visitedNodes) {
            throw new InvalidArgumentException('The API query exceeds the maximum number of input entries.');
        }

        foreach ($parameters as $key => $value) {
            if ($visitedNodes >= self::MAX_VISITED_NODES) {
                throw new InvalidArgumentException('The API query exceeds the maximum number of input entries.');
            }
            $visitedNodes++;
            if ($value === null) {
                continue;
            }

            $segment = (string) $key;
            if ($segment === '' || strpbrk($segment, "\0[]") !== false || ($prefix === '' && strpbrk($segment, ' .') !== false)) {
                throw new InvalidArgumentException('Supply simple parameter names and use nested arrays for bracketed query parameters.');
            }

            if ($value === []) {
                continue;
            }

            $nameLength = strlen($prefix) + strlen($segment) + ($prefix === '' ? 0 : 2);
            if ($nameLength >= self::MAX_ENCODED_BYTES) {
                throw new InvalidArgumentException('The API query exceeds the maximum encoded size.');
            }

            // The final URL limit does not account for intermediate paths of
            // nonempty subtrees that eventually contain only omitted values.
            if ($nameLength > self::MAX_CONSTRUCTED_NAME_BYTES - $constructedNameBytes) {
                throw new InvalidArgumentException('The API query exceeds the intermediate path budget.');
            }
            $constructedNameBytes += $nameLength;

            $name = $prefix === '' ? $segment : $prefix.'['.$segment.']';
            if (is_array($value)) {
                self::append($pairs, $value, $encodedBytes, $visitedNodes, $constructedNameBytes, $name, $depth + 1);

                continue;
            }

            if (!is_scalar($value) || (is_float($value) && !is_finite($value))) {
                throw new InvalidArgumentException('The API query contains an unsupported parameter value.');
            }

            $wireValue = is_bool($value) ? (string) (int) $value : (string) $value;
            if (count($pairs) >= self::MAX_PAIRS) {
                throw new InvalidArgumentException('The API query exceeds the maximum number of parameters.');
            }

            $separatorBytes = $pairs === [] ? 0 : 1;
            if ($nameLength + 1 + strlen($wireValue) + $separatorBytes > self::MAX_ENCODED_BYTES - $encodedBytes) {
                throw new InvalidArgumentException('The API query exceeds the maximum encoded size.');
            }

            $pair = rawurlencode($name).'='.rawurlencode($wireValue);
            $pairBytes = strlen($pair) + $separatorBytes;
            if ($pairBytes > self::MAX_ENCODED_BYTES - $encodedBytes) {
                throw new InvalidArgumentException('The API query exceeds the maximum encoded size.');
            }

            $pairs[] = $pair;
            $encodedBytes += $pairBytes;
        }
    }
}
