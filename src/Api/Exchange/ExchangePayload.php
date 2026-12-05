<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use SensitiveParameter;
use stdClass;

/**
 * Reads the stable types of exchange fields while preserving extensible JSON properties.
 *
 * @internal
 */
final class ExchangePayload
{
    /**
     * Requires a JSON object at the contract boundary.
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return stdClass
     */
    public static function object(#[SensitiveParameter] mixed $value, #[SensitiveParameter] ResponseMetadata $metadata): stdClass
    {
        if (!$value instanceof stdClass) {
            throw new ProtocolException('The exchange result must contain a JSON object.', $metadata);
        }

        return $value;
    }

    /**
     * Preserves a nullable JSON object without coercing other shapes.
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return stdClass|null
     */
    public static function optionalObject(#[SensitiveParameter] mixed $value, #[SensitiveParameter] ResponseMetadata $metadata): ?stdClass
    {
        return $value === null ? null : self::object($value, $metadata);
    }

    /**
     * Requires a JSON list while allowing an empty collection.
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return list<mixed>
     */
    public static function list(#[SensitiveParameter] mixed $value, #[SensitiveParameter] ResponseMetadata $metadata): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new ProtocolException('The exchange result must contain a JSON list.', $metadata);
        }

        return $value;
    }

    /**
     * Maps a JSON list through the supplied domain decoder.
     *
     * @template T
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @param callable(mixed, ResponseMetadata): T $decode
     * @return list<T>
     */
    public static function mapList(#[SensitiveParameter] mixed $value, #[SensitiveParameter] ResponseMetadata $metadata, callable $decode): array
    {
        $items = [];
        foreach (self::list($value, $metadata) as $item) {
            $items[] = $decode($item, $metadata);
        }

        return $items;
    }

    /**
     * Reads a required string without changing its wire representation.
     *
     * @param mixed $value
     * @param string $field A fixed field name for protocol diagnostics.
     * @param ResponseMetadata $metadata
     * @return string
     */
    public static function string(#[SensitiveParameter] mixed $value, string $field, #[SensitiveParameter] ResponseMetadata $metadata): string
    {
        if (!is_string($value)) {
            throw new ProtocolException('The exchange field '.$field.' must be a string.', $metadata);
        }

        return $value;
    }

    /**
     * Preserves an optional value as returned by the exchanger.
     *
     * @param mixed $value
     * @param string $field
     * @param ResponseMetadata $metadata
     * @return string|null
     */
    public static function nullableString(#[SensitiveParameter] mixed $value, string $field, #[SensitiveParameter] ResponseMetadata $metadata): ?string
    {
        return $value === null ? null : self::string($value, $field, $metadata);
    }

    /**
     * Preserves a decimal string exactly and rejects JSON numbers.
     *
     * @param mixed $value
     * @param string $field
     * @param ResponseMetadata $metadata
     * @return string
     */
    public static function decimal(#[SensitiveParameter] mixed $value, string $field, #[SensitiveParameter] ResponseMetadata $metadata): string
    {
        $value = self::string($value, $field, $metadata);
        if (preg_match('/\A-?[0-9]+(?:\.[0-9]+)?\z/D', $value) !== 1) {
            throw new ProtocolException('The exchange field '.$field.' must be a decimal string.', $metadata);
        }

        return $value;
    }

    /**
     * Reads an optional decimal without rounding or normalizing it.
     *
     * @param mixed $value
     * @param string $field
     * @param ResponseMetadata $metadata
     * @return string|null
     */
    public static function nullableDecimal(#[SensitiveParameter] mixed $value, string $field, #[SensitiveParameter] ResponseMetadata $metadata): ?string
    {
        return $value === null ? null : self::decimal($value, $field, $metadata);
    }

    /**
     * Reads an integer without coercing a numeric string or decimal value.
     *
     * @param mixed $value
     * @param string $field
     * @param ResponseMetadata $metadata
     * @return int
     */
    public static function integer(#[SensitiveParameter] mixed $value, string $field, #[SensitiveParameter] ResponseMetadata $metadata): int
    {
        if (!is_int($value)) {
            throw new ProtocolException('The exchange field '.$field.' must be an integer.', $metadata);
        }

        return $value;
    }

    /**
     * Reads an integer or a null value.
     *
     * @param mixed $value
     * @param string $field
     * @param ResponseMetadata $metadata
     * @return int|null
     */
    public static function nullableInteger(#[SensitiveParameter] mixed $value, string $field, #[SensitiveParameter] ResponseMetadata $metadata): ?int
    {
        return $value === null ? null : self::integer($value, $field, $metadata);
    }

    /**
     * Reads a boolean without accepting other truthy values.
     *
     * @param mixed $value
     * @param string $field
     * @param ResponseMetadata $metadata
     * @return bool
     */
    public static function boolean(#[SensitiveParameter] mixed $value, string $field, #[SensitiveParameter] ResponseMetadata $metadata): bool
    {
        if (!is_bool($value)) {
            throw new ProtocolException('The exchange field '.$field.' must be a boolean.', $metadata);
        }

        return $value;
    }
}
