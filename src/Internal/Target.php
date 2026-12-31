<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use IEXExchanger\Sdk\Exception\InputException;
use SensitiveParameter;

/**
 * Constructs the encoded path and canonical query once for transmission and signing.
 * Indexed values keep their original positions, including sparse integer indices.
 * All parameters are raw caller values. Already-escaped percent signs are treated
 * as literal data so a parameter can never supply a second path segment.
 *
 * @internal
 */
final class Target
{
    private const int MAX_BYTES = 65_536;

    /**
     * @var list<string> Completed RFC 3986 pairs awaiting the final bytewise sort.
     */
    private array $pairs = [];

    private int $entries = 65_536;
    private int $pathBytes = 4_194_304;
    private int $queryBytes = self::MAX_BYTES;

    /**
     * Binds only named placeholders present in the operation catalog.
     *
     * Navigation segments are rejected before escaping because HTTP clients
     * may remove them when resolving the URI, changing the signed path.
     *
     * @param Operation $operation Catalog entry with a relative URI template.
     * @param array<string, int|string> $parameters Raw values keyed by placeholder name.
     * @return string Versioned path ready for transmission, without a query.
     *
     * @throws InputException For missing or extra parameters and oversized identifiers.
     */
    public static function path(Operation $operation, #[SensitiveParameter] array $parameters): string
    {
        $path = $operation->path();
        foreach ($parameters as $name => $value) {
            $placeholder = '{'.$name.'}';
            $segment = (string) $value;
            if (!str_contains($path, $placeholder) || in_array($segment, ['', '.', '..'], true) || strlen($segment) > 4_096) {
                throw new InputException('Invalid path identifier.');
            }
            $encoded = rawurlencode($segment);
            if (strlen($encoded) > 8_192) {
                throw new InputException('The path identifier exceeds the encoded byte limit.');
            }
            $path = str_replace($placeholder, $encoded, $path);
        }
        if (str_contains($path, '{') || strlen($path) > 16_384) {
            throw new InputException('Missing path identifier or oversized path.');
        }

        return '/api/v3'.$path;
    }

    /**
     * Sorts complete escaped key-value pairs bytewise, omitting nulls and empty subtrees.
     *
     * List and map keys form explicit bracketed paths before escaping. Sorting
     * the escaped pairs produces the order used by the API signature verifier.
     *
     * @param array<array-key, mixed> $parameters Nested strings, integers, booleans or nulls.
     * @return string Query without a leading question mark, empty when all fields are omitted.
     *
     * @throws InputException For ambiguous names, invalid values or excessive traversal.
     */
    public static function query(#[SensitiveParameter] array $parameters): string
    {
        $target = new self();
        $target->visit($parameters, '', 0);
        sort($target->pairs, SORT_STRING);

        return implode('&', $target->pairs);
    }

    /**
     * Bounds traversal separately from output so repeated omitted values cannot cause
     * unlimited work. Rejects field names that would be rewritten by the server parser.
     *
     * @param array<array-key, mixed> $parameters Children of the current query field.
     * @param string $prefix Accumulated field name before percent encoding.
     * @param int $depth Number of parent maps traversed so far.
     * @return void
     *
     * @throws InputException When an entry cannot be represented faithfully within the limits.
     */
    private function visit(#[SensitiveParameter] array $parameters, #[SensitiveParameter] string $prefix, int $depth): void
    {
        $this->entries -= count($parameters);
        if ($this->entries < 0 || $depth > 32) {
            throw new InputException('Query traversal exceeds the client limit.');
        }
        foreach ($parameters as $key => $value) {
            if ($value === null || $value === []) {
                continue;
            }
            $key = (string) $key;
            if ($key === '' || strlen($key) > self::MAX_BYTES || strpbrk($key, "[]\0") !== false
                || ($depth === 0 && strpbrk($key, '. ') !== false)) {
                throw new InputException('Invalid query field name.');
            }
            $name = $depth === 0 ? $key : $prefix.'['.$key.']';
            $this->pathBytes -= strlen($name);
            if ($this->pathBytes < 0 || strlen($name) > self::MAX_BYTES) {
                throw new InputException('Query exceeds the intermediate path budget.');
            }
            if (is_array($value)) {
                $this->visit($value, $name, $depth + 1);
                continue;
            }
            if (!is_bool($value) && !is_string($value) && !is_int($value)) {
                throw new InputException('Unsupported query value.');
            }
            $text = is_bool($value) ? (string) (int) $value : (string) $value;
            if (count($this->pairs) >= 1_024 || strlen($text) > $this->queryBytes) {
                throw new InputException('Query exceeds the pair or byte limit.');
            }
            $pair = rawurlencode($name).'='.rawurlencode($text);
            $this->queryBytes -= strlen($pair) + ($this->pairs === [] ? 0 : 1);
            if ($this->queryBytes < 0) {
                throw new InputException('Query exceeds the byte limit.');
            }
            $this->pairs[] = $pair;
        }
    }
}
