<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use SensitiveParameter;
use stdClass;

/**
 * Checks protocol field types when hydrating webhook result models.
 *
 * @internal
 */
final readonly class Payload
{
    /**
     * Receives a JSON object and the metadata used for decoding errors.
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     *
     * @throws ProtocolException If the payload is not an object.
     */
    public function __construct(#[SensitiveParameter] mixed $value, #[SensitiveParameter] private ResponseMetadata $metadata)
    {
        if (!$value instanceof stdClass) {
            throw $this->invalid('object');
        }

        $this->value = $value;
    }

    private stdClass $value;

    /**
     * Reads a required string field.
     *
     * @param string $field
     * @return string
     */
    public function string(string $field): string
    {
        return $this->nullableString($field) ?? throw $this->invalid($field);
    }

    /**
     * Reads a nullable or absent string field.
     *
     * @param string $field
     * @return string|null
     */
    public function nullableString(string $field): ?string
    {
        $value = $this->get($field);

        return $value === null || is_string($value) ? $value : throw $this->invalid($field);
    }

    /**
     * Reads a required count or status number.
     *
     * @param string $field
     * @return int
     */
    public function integer(string $field): int
    {
        return $this->nullableInteger($field) ?? throw $this->invalid($field);
    }

    /**
     * Reads a nullable or absent count or status number.
     *
     * @param string $field
     * @return int|null
     */
    public function nullableInteger(string $field): ?int
    {
        $value = $this->get($field);

        return $value === null || is_int($value) ? $value : throw $this->invalid($field);
    }

    /**
     * Reads a required boolean field.
     *
     * @param string $field
     * @return bool
     */
    public function boolean(string $field): bool
    {
        $value = $this->get($field);

        return is_bool($value) ? $value : throw $this->invalid($field);
    }

    /**
     * Reads a dynamic JSON object without collapsing its shape into an array.
     *
     * @param string $field
     * @return stdClass
     */
    public function object(string $field): stdClass
    {
        return $this->nullableObject($field) ?? throw $this->invalid($field);
    }

    /**
     * Reads a dynamic JSON object that the server may omit or return as null.
     *
     * @param string $field
     * @return stdClass|null
     */
    public function nullableObject(string $field): ?stdClass
    {
        $value = $this->get($field);

        return $value === null || $value instanceof stdClass ? $value : throw $this->invalid($field);
    }

    /**
     * Reads a list of strings, including a valid empty list.
     *
     * @param string $field
     * @return list<string>
     */
    public function strings(string $field): array
    {
        $values = [];
        foreach ($this->list($field) as $value) {
            if (!is_string($value)) {
                throw $this->invalid($field);
            }

            $values[] = $value;
        }

        return $values;
    }

    /**
     * Maps a list to its typed result items.
     *
     * @template T
     *
     * @param string $field
     * @param callable(mixed, ResponseMetadata): T $decode
     * @param bool $optional Whether an absent list is allowed.
     * @param int|null $maxItems Maximum items accepted in a page, when applicable.
     * @return list<T>
     */
    public function items(string $field, callable $decode, bool $optional = false, ?int $maxItems = null): array
    {
        if ($optional && $this->get($field) === null) {
            return [];
        }

        $items = $this->list($field);
        if ($maxItems !== null && count($items) > $maxItems) {
            throw $this->invalid($field.' page size');
        }

        return array_map(fn (mixed $item) => $decode($item, $this->metadata), $items);
    }

    /**
     * Reads a required JSON list.
     *
     * @param string $field
     * @return list<mixed>
     */
    private function list(string $field): array
    {
        $value = $this->get($field);
        if (!is_array($value) || !array_is_list($value)) {
            throw $this->invalid($field);
        }

        return $value;
    }

    /**
     * Reads a named value after the top-level object check.
     *
     * @param string $field
     * @return mixed
     */
    private function get(string $field): mixed
    {
        return $this->value->{$field} ?? null;
    }

    /**
     * Identifies the malformed field without including its contents in diagnostics.
     *
     * @param string $field
     * @return ProtocolException
     */
    private function invalid(string $field): ProtocolException
    {
        return new ProtocolException('The API returned an invalid webhook '.$field.'.', $this->metadata);
    }
}
