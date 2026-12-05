<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use Closure;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use SensitiveParameter;
use stdClass;

/**
 * Reads typed values from an API object without coercing JSON numbers or containers.
 *
 * @internal
 */
final readonly class Payload
{
    /**
     * Associates a decoded object with the response metadata used on protocol errors.
     *
     * @param stdClass $fields
     * @param ResponseMetadata $metadata
     */
    private function __construct(#[SensitiveParameter] private stdClass $fields, #[SensitiveParameter] private ResponseMetadata $metadata)
    {
    }

    /**
     * Opens a decoded JSON object.
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     *
     * @throws ProtocolException If the value is not an object.
     */
    public static function read(#[SensitiveParameter] mixed $value, #[SensitiveParameter] ResponseMetadata $metadata): self
    {
        if (! $value instanceof stdClass) {
            throw new ProtocolException('Expected an API result object.', $metadata);
        }

        return new self($value, $metadata);
    }

    /**
     * Selects a named response member before applying its operation-specific decoder.
     *
     * @template TResult
     * @param string $key
     * @param callable(mixed, ResponseMetadata): TResult $decode
     * @return Closure(mixed, ResponseMetadata): TResult
     */
    public static function fieldDecoder(string $key, callable $decode): Closure
    {
        return static fn (#[SensitiveParameter] mixed $value, #[SensitiveParameter] ResponseMetadata $metadata): mixed => $decode(
            self::read($value, $metadata)->value($key),
            $metadata,
        );
    }

    /**
     * Decodes a list result, or a named list inside an object result.
     *
     * @template TItem
     * @param callable(mixed, ResponseMetadata): TItem $decode
     * @param string|null $key
     * @return Closure(mixed, ResponseMetadata): list<TItem>
     */
    public static function listDecoder(callable $decode, ?string $key = null): Closure
    {
        return static fn (#[SensitiveParameter] mixed $value, #[SensitiveParameter] ResponseMetadata $metadata): array => $key === null
            ? self::mapItems($value, $metadata, $decode)
            : self::read($value, $metadata)->map($key, $decode);
    }

    /**
     * Maps a JSON list using the same response metadata for every item.
     *
     * @template TItem
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @param callable(mixed, ResponseMetadata): TItem $decode
     * @return list<TItem>
     *
     * @throws ProtocolException If the value is not a list or an item is malformed.
     */
    public static function mapItems(#[SensitiveParameter] mixed $value, #[SensitiveParameter] ResponseMetadata $metadata, callable $decode): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw new ProtocolException('Expected an API result list.', $metadata);
        }

        return array_map(static fn (mixed $item): mixed => $decode($item, $metadata), $value);
    }

    /**
     * Maps one list-valued member of the result object.
     *
     * @template TItem
     * @param string $key
     * @param callable(mixed, ResponseMetadata): TItem $decode
     * @return list<TItem>
     */
    public function map(string $key, callable $decode): array
    {
        return self::mapItems($this->value($key), $this->metadata, $decode);
    }

    /**
     * Returns a member while preserving its original JSON type.
     *
     * @param string $key
     * @return mixed
     */
    public function value(string $key): mixed
    {
        return $this->fields->{$key} ?? null;
    }

    /**
     * Returns a required string without trimming or reformatting it.
     *
     * @param string $key
     * @return string
     */
    public function string(string $key): string
    {
        $value = $this->value($key);

        return is_string($value) ? $value : $this->invalid($key);
    }

    /**
     * Returns a string when present, preserving the server's null representation.
     *
     * @param string $key
     * @return string|null
     */
    public function nullableString(string $key): ?string
    {
        return $this->value($key) === null ? null : $this->string($key);
    }

    /**
     * Returns a decimal string and keeps all fractional digits supplied by the API.
     *
     * @param string $key
     * @return string
     */
    public function decimal(string $key): string
    {
        $value = $this->string($key);

        return preg_match('/\A-?[0-9]+(?:\.[0-9]+)?\z/', $value) === 1 ? $value : $this->invalid($key);
    }

    /**
     * Returns a JSON integer without accepting numeric strings.
     *
     * @param string $key
     * @return int
     */
    public function integer(string $key): int
    {
        $value = $this->value($key);

        return is_int($value) ? $value : $this->invalid($key);
    }

    /**
     * Returns an optional integer without coercing it.
     *
     * @param string $key
     * @return int|null
     */
    public function nullableInteger(string $key): ?int
    {
        return $this->value($key) === null ? null : $this->integer($key);
    }

    /**
     * Returns a finite JSON number for a field whose contract permits a fractional number.
     * PHP can decode an overflowing JSON exponent as infinity, which is not a usable API value.
     *
     * @param string $key
     * @return int|float
     */
    public function number(string $key): int|float
    {
        $value = $this->value($key);

        return is_int($value) || (is_float($value) && is_finite($value))
            ? $value
            : $this->invalid($key);
    }

    /**
     * Returns a required JSON boolean without accepting truthy scalars.
     *
     * @param string $key
     * @return bool
     */
    public function boolean(string $key): bool
    {
        $value = $this->value($key);

        return is_bool($value) ? $value : $this->invalid($key);
    }

    /**
     * Returns an optional JSON boolean.
     *
     * @param string $key
     * @return bool|null
     */
    public function nullableBoolean(string $key): ?bool
    {
        return $this->value($key) === null ? null : $this->boolean($key);
    }

    /**
     * Returns an object, preserving keys and the distinction between objects and lists.
     *
     * @param string $key
     * @return stdClass
     */
    public function object(string $key): stdClass
    {
        $value = $this->value($key);

        return $value instanceof stdClass ? $value : $this->invalid($key);
    }

    /**
     * Returns an open object if present.
     *
     * @param string $key
     * @return stdClass|null
     */
    public function nullableObject(string $key): ?stdClass
    {
        return $this->value($key) === null ? null : $this->object($key);
    }

    /**
     * Returns a list of strings without reindexing or dropping malformed items.
     *
     * @param string $key
     * @return list<string>
     */
    public function strings(string $key): array
    {
        return $this->map($key, function (mixed $item) use ($key): string {
            return is_string($item) ? $item : $this->invalid($key);
        });
    }

    /**
     * Returns a child reader with the same error context.
     *
     * @param string $key
     * @return self
     */
    public function child(string $key): self
    {
        return new self($this->object($key), $this->metadata);
    }

    /**
     * Identifies a malformed field without including its value in the exception.
     *
     * @param string $key
     * @return never
     *
     * @throws ProtocolException
     */
    private function invalid(string $key): never
    {
        throw new ProtocolException('The API result has an invalid '.$key.' field.', $this->metadata);
    }
}
