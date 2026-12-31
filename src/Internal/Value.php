<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use Closure;
use IEXExchanger\Sdk\Exception\ProtocolException;
use SensitiveParameter;
use stdClass;

/**
 * Checks JSON values without implicit casts or guesses about unknown codes.
 * Each decoder accepts untrusted data and emits only SDK-authored diagnostics.
 *
 * @internal
 */
final class Value
{
    /**
     * Recognizes the UUID spelling shared by upload reservations and signed deliveries.
     * Letter case is immaterial for lookup, but signing still requires the original text.
     *
     * @param string $value Identifier or nonce exactly as received.
     * @return bool Whether all five hexadecimal groups have the expected length.
     */
    public static function isUuid(#[SensitiveParameter] string $value): bool
    {
        return preg_match('/\A[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}\z/i', $value) === 1;
    }

    /**
     * Distinguishes a public manual verification reference from a database ID.
     * The API exposes this opaque string under the name uuid, without requiring
     * the hexadecimal format used for upload intents.
     *
     * @param string $value Reference supplied for lookup or returned with a submission.
     * @return bool Whether the reference can identify a manual identity check.
     */
    public static function isIdentityReference(#[SensitiveParameter] string $value): bool
    {
        $reference = trim($value);

        return $reference !== '' && preg_match('/\A[0-9]+\z/', $reference) !== 1;
    }

    /**
     * Checks that all supplied identifiers refer to a single record. Partial
     * projections can omit a nested reference without introducing a sentinel ID.
     *
     * @param int|null ...$ids Known IDs from a selection and its related response objects.
     * @return void
     *
     * @throws ProtocolException If a supplied ID is nonpositive or contradicts another reference.
     */
    public static function sameId(?int ...$ids): void
    {
        $expected = null;
        foreach ($ids as $id) {
            if ($id === null) {
                continue;
            }
            $expected ??= $id;
            if ($id < 1 || $id !== $expected) {
                throw new ProtocolException('The API returned inconsistent resource identifiers.');
            }
        }
    }

    /**
     * Binds a successful response to the ID selected for this request. Comparing
     * within the decoder keeps the HTTP trace available if the response is unrelated.
     *
     * @template T
     * @param int|null $expected Explicit request ID or null for a server-resolved selection.
     * @param callable(mixed): T $decode Decoder for this operation's result.
     * @param callable(T): ?int $identify Extracts the corresponding ID when included in the response.
     * @return Closure(mixed): T A decoder that withholds unrelated records.
     */
    public static function matchingId(?int $expected, callable $decode, callable $identify): Closure
    {
        return static function (#[SensitiveParameter] mixed $value) use ($expected, $decode, $identify) {
            $result = $decode($value);
            self::sameId($expected, $identify($result));

            return $result;
        };
    }

    /**
     * Checks presence separately from nullability for explicitly null fields.
     *
     * @param stdClass $object Model data before the required field is decoded.
     * @param string $key Wire name whose presence is mandatory even when its value may be null.
     * @return mixed The original field, including an explicitly supplied null.
     *
     * @throws ProtocolException When the response omits the requested field.
     */
    public static function required(#[SensitiveParameter] stdClass $object, string $key): mixed
    {
        if (!property_exists($object, $key)) {
            throw new ProtocolException('The API object is missing a required field.');
        }

        return $object->{$key};
    }

    /**
     * Reads an object, preserving the distinction between {} and [].
     *
     * @param mixed $value Candidate JSON object, including an empty object.
     * @return stdClass The original object, preserving extension keys and values.
     *
     * @throws ProtocolException When a required record is absent, scalar or a list.
     */
    public static function object(#[SensitiveParameter] mixed $value): stdClass
    {
        if (!$value instanceof stdClass) {
            throw new ProtocolException('Expected an API object.');
        }

        return $value;
    }

    /**
     * Accepts strings exactly as sent, including decimal scale and leading zeros.
     *
     * @param mixed $value Field whose exact spelling is part of the response contract.
     * @return string The exact decoded string with no trimming or locale conversion.
     *
     * @throws ProtocolException When the API sends a non-string value.
     */
    public static function text(#[SensitiveParameter] mixed $value): string
    {
        if (!is_string($value)) {
            throw new ProtocolException('Expected an API string.');
        }

        return $value;
    }

    /**
     * Checks a closed set of wire values without normalizing case or spelling.
     *
     * @template T of string
     * @param mixed $value
     * @param non-empty-list<T> $choices
     * @return T
     *
     * @throws ProtocolException If the field does not identify a supported choice.
     */
    public static function choice(#[SensitiveParameter] mixed $value, array $choices): string
    {
        foreach ($choices as $choice) {
            if ($value === $choice) {
                return $choice;
            }
        }

        throw new ProtocolException('Unexpected API choice.');
    }

    /**
     * Distinguishes a required monetary value from an empty string. Preserve
     * zeroes and scale even when the amount exceeds native numeric precision.
     *
     * @param mixed $value Amount returned by a quote, order, payment or payout.
     * @return string The original monetary text, without numeric conversion.
     *
     * @throws ProtocolException When the API omits the amount or returns blank or non-text data.
     */
    public static function amount(#[SensitiveParameter] mixed $value): string
    {
        $amount = self::text($value);
        if (trim($amount) === '') {
            throw new ProtocolException('The API returned an empty amount.');
        }

        return $amount;
    }

    /**
     * Refuses numeric strings and floats for integer identifiers and counters.
     *
     * @param mixed $value Decoded value to distinguish from a numeric string or float.
     * @return int The wire integer, with no fallback to zero.
     *
     * @throws ProtocolException When the decoded value is not a native integer.
     */
    public static function integer(#[SensitiveParameter] mixed $value): int
    {
        if (!is_int($value)) {
            throw new ProtocolException('Expected an API integer.');
        }

        return $value;
    }

    /**
     * Preserves either supported representation of a selection identifier.
     *
     * @param mixed $value Reference the endpoint permits as either JSON text or an integer.
     * @return int|string The original token. In particular, a code such as "007" stays textual.
     *
     * @throws ProtocolException When the identifier has another JSON type.
     */
    public static function identifier(#[SensitiveParameter] mixed $value): string|int
    {
        return is_int($value) ? $value : self::text($value);
    }

    /**
     * Converts percentages only, rejecting out-of-range JSON exponents.
     *
     * @param mixed $value Numeric measurement returned by the API.
     * @return float A finite percentage for display or comparison. Keep monetary fields textual.
     *
     * @throws ProtocolException When the value is not numeric or would overflow.
     */
    public static function number(#[SensitiveParameter] mixed $value): float
    {
        if ((!is_int($value) && !is_float($value)) || !is_finite($value)) {
            throw new ProtocolException('Expected a finite API number.');
        }

        return (float) $value;
    }

    /**
     * Reads a literal boolean without interpreting numerical or text flags.
     *
     * @param mixed $value Decision that must arrive as a JSON boolean.
     * @return bool The server decision, including an explicit false.
     *
     * @throws ProtocolException When a flag is missing or has a non-boolean type.
     */
    public static function flag(#[SensitiveParameter] mixed $value): bool
    {
        if (!is_bool($value)) {
            throw new ProtocolException('Expected an API boolean.');
        }

        return $value;
    }

    /**
     * Enforces explicitly withheld response fields, such as a delivery body.
     *
     * @param mixed $value Field the operation requires the server to leave empty.
     * @return null Confirms that the field did not contain undisclosed content.
     *
     * @throws ProtocolException If a protected or inapplicable field carries a value.
     */
    public static function nothing(#[SensitiveParameter] mixed $value): null
    {
        if ($value !== null) {
            throw new ProtocolException('Expected a null API field.');
        }

        return null;
    }

    /**
     * Retains open data for schema entries that impose no item type.
     *
     * @param mixed $value Installation-specific field with no fixed schema.
     * @return mixed Original JSON data, subject to the envelope byte and token budgets.
     */
    public static function extension(#[SensitiveParameter] mixed $value): mixed
    {
        return $value;
    }

    /**
     * Preserves diagnostic data as a map or list according to the wire shape.
     *
     * @param mixed $value Structured payload that can use either JSON collection shape.
     * @return stdClass|array<mixed>
     *
     * @throws ProtocolException If open diagnostic data is a scalar or null.
     */
    public static function container(#[SensitiveParameter] mixed $value): stdClass|array
    {
        return is_array($value) ? $value : self::object($value);
    }

    /**
     * Requires a wrapper field before invoking the nested result decoder.
     *
     * @template T
     * @param string $key Property to unwrap before applying the result decoder.
     * @param callable(mixed): T $decode
     * @return Closure(mixed): T
     */
    public static function field(string $key, callable $decode): Closure
    {
        return static function (#[SensitiveParameter] mixed $value) use ($key, $decode) {
            $result = self::object($value);

            return $decode($result->{$key} ?? null);
        };
    }

    /**
     * Reads a required nullable property, distinguishing an explicit null
     * from an omitted key. Only a non-null value reaches the nested decoder.
     *
     * @template T
     * @param stdClass $object Parent of an optional response field.
     * @param string $key Name to check before invoking the non-null decoder.
     * @param callable(mixed): T $decode
     * @return T|null
     *
     * @throws ProtocolException If the key is absent or its value is malformed.
     */
    public static function nullable(#[SensitiveParameter] stdClass $object, string $key, callable $decode): mixed
    {
        $value = self::required($object, $key);

        return $value === null ? null : $decode($value);
    }

    /**
     * Binds the collection decoder before an HTTP operation starts.
     * A supplied maximum is enforced before constructing individual items.
     *
     * @template T
     * @param callable(mixed): T $decode
     * @param int|null $maximum Optional item cap for the resulting collection decoder.
     * @return Closure(mixed): list<T>
     */
    public static function listOf(callable $decode, ?int $maximum = null): Closure
    {
        return static fn (#[SensitiveParameter] mixed $value): array => self::items($value, $decode, $maximum);
    }

    /**
     * Checks the entire list length before allocating any model instances.
     * The original order is preserved, including duplicates.
     *
     * @template T
     * @param mixed $value Ordered collection as decoded from the response body.
     * @param callable(mixed): T $decode
     * @param int|null $maximum Maximum number of elements allowed before item construction.
     * @return list<T>
     *
     * @throws ProtocolException If the list is malformed or beyond its page limit.
     */
    public static function items(#[SensitiveParameter] mixed $value, callable $decode, ?int $maximum = null): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new ProtocolException('Expected an API list.');
        }
        if ($maximum !== null && count($value) > $maximum) {
            throw new ProtocolException('The result page exceeds the maximum size.');
        }

        $items = [];
        foreach ($value as $entry) {
            $items[] = $decode($entry);
        }

        return $items;
    }

    /**
     * Validates maps by value, retaining unrecognized keys and accepting
     * empty maps from APIs whose empty collections are serialized as lists.
     *
     * @template T
     * @param mixed $value Keyed collection from the server, preserving the original keys.
     * @param callable(mixed): T $decode
     * @return array<array-key, T>
     *
     * @throws ProtocolException If a key maps to an unsupported value.
     */
    public static function entries(#[SensitiveParameter] mixed $value, callable $decode): array
    {
        if ($value === []) {
            return [];
        }

        $entries = [];
        foreach (get_object_vars(self::object($value)) as $key => $item) {
            $entries[$key] = $decode($item);
        }

        return $entries;
    }
}
