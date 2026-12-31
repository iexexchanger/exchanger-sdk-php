<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Page;
use SensitiveParameter;
use stdClass;

/**
 * Validates input without reflecting customer-provided values in exceptions.
 * Numeric strings are checked lexically, preserving their scale in the request.
 *
 * @internal
 */
final class Guard
{
    /**
     * Obtains the expected route from an explicit selection or a server snapshot.
     * A pair alone does not determine a numeric route until the server resolves it.
     *
     * @param array<array-key, mixed> $fields Typed selectors or the top-level fields of saved JSON.
     * @return int|null The selected route, if the request identifies it by ID.
     *
     * @throws InputException If the request and snapshot disagree or an ID is malformed.
     */
    public static function routeId(#[SensitiveParameter] array $fields): ?int
    {
        $expected = null;
        $snapshot = $fields['snapshot'] ?? null;
        if ($snapshot !== null && (!$snapshot instanceof stdClass || !isset($snapshot->route_id))) {
            throw new InputException('Expected a snapshot with a route identifier.');
        }
        foreach ([$fields['route_id'] ?? null, $snapshot?->route_id] as $candidate) {
            if ($candidate === null) {
                continue;
            }
            if (!is_int($candidate) || $candidate < 1 || ($expected !== null && $candidate !== $expected)) {
                throw new InputException('The request must identify one consistent route.');
            }
            $expected = $candidate;
        }

        return $expected;
    }

    /**
     * Checks endpoint, event and delivery references before signing a URL or
     * test request. Delivery filters accept one UUID each, never a list.
     *
     * @param mixed $reference
     * @return string UUID with its original letter case preserved.
     *
     * @throws InputException If a supplied identifier is not a UUID string.
     */
    public static function webhookReference(#[SensitiveParameter] mixed $reference): string
    {
        if (!is_string($reference) || !Value::isUuid($reference)) {
            throw new InputException('Expected a webhook UUID.');
        }

        return $reference;
    }

    /**
     * Checks a reservation before constructing a signed path or attaching it
     * to a verification request. The spelling from allocation is preserved.
     *
     * @param string $reference Upload intent UUID returned by the files resource.
     * @return string Identifier ready to use as a path segment or JSON value.
     *
     * @throws InputException If the supplied reference is not a UUID.
     */
    public static function uploadIntent(#[SensitiveParameter] string $reference): string
    {
        if (!Value::isUuid($reference)) {
            throw new InputException('Expected an upload intent UUID.');
        }

        return $reference;
    }

    /**
     * Checks every document in one verification. Each intent is consumed once,
     * even when two form fields refer to it using different letter cases.
     *
     * @param array<array-key, mixed> $groups Lists of document references grouped by field.
     * @param int $limit Maximum number of uploads per group.
     * @return void
     *
     * @throws InputException For invalid, repeated or excessive document references.
     */
    public static function uploadGroups(#[SensitiveParameter] array $groups, int $limit): void
    {
        $seen = [];
        foreach ($groups as $group) {
            if (!is_array($group)) {
                throw new InputException('Expected a list of upload intent UUIDs.');
            }
            foreach (self::strings($group, $limit) as $reference) {
                $key = strtolower(self::uploadIntent($reference));
                if (isset($seen[$key])) {
                    throw new InputException('Each verification document requires its own upload intent.');
                }
                $seen[$key] = true;
            }
        }
    }

    /**
     * Rejects sentinels that cannot identify a resource.
     *
     * @param int $value Required numeric identifier from an operation argument.
     * @return int The supplied ID, suitable for a path or typed request.
     *
     * @throws InputException If the identifier is zero or negative.
     */
    public static function positive(int $value): int
    {
        if ($value < 1) {
            throw new InputException('A positive identifier is required.');
        }

        return $value;
    }

    /**
     * Applies the same rate choices to constructed and saved pricing requests.
     * A saved null leaves the selection to the server and stays in the signed bytes.
     *
     * @param mixed $mode Rate selection or null to leave the choice to the route.
     * @return void
     *
     * @throws InputException If the value does not identify a supported mode.
     */
    public static function rateMode(#[SensitiveParameter] mixed $mode): void
    {
        if ($mode !== null && !RateModes::accepts($mode)) {
            throw new InputException('Unsupported rate mode.');
        }
    }

    /**
     * Leaves an omitted filter absent and validates explicit identifiers.
     *
     * @param int|null $value Optional reference, where null leaves the choice to the server.
     * @return int|null The validated ID, or null to omit this selector.
     *
     * @throws InputException When a provided value cannot identify a resource.
     */
    public static function optionalId(?int $value): ?int
    {
        return $value === null ? null : self::positive($value);
    }

    /**
     * Applies the server maximum to both indexed pages and receipt windows.
     *
     * @param int|null $value Requested item count or null for the endpoint default.
     * @return int|null The requested window or null for the installation default.
     *
     * @throws InputException If a request could exceed the supported page size.
     */
    public static function pageSize(?int $value): ?int
    {
        if ($value !== null && ($value < 1 || $value > Page::MAX_SIZE)) {
            throw new InputException('Page size must be between 1 and 100.');
        }

        return $value;
    }

    /**
     * Checks a closed set of accepted input values with exact casing.
     *
     * @param string $value Literal selection to compare with the accepted spellings.
     * @param list<string> $choices
     * @return string The literal accepted token.
     *
     * @throws InputException If the input is outside the closed set.
     */
    public static function choice(#[SensitiveParameter] string $value, array $choices): string
    {
        if (!in_array($value, $choices, true)) {
            throw new InputException('Unsupported selection.');
        }

        return $value;
    }

    /**
     * Counts Unicode code points without trimming the original bytes. A zero
     * minimum admits empty optional form fields as specified by the route.
     *
     * @param string $value UTF-8 input whose original spelling must survive validation.
     * @param int $maximum Character limit measured in Unicode code points.
     * @param int $minimum Minimum number of code points for a supplied value.
     * @return string The exact text, with significant whitespace preserved.
     *
     * @throws InputException If text is blank, invalid UTF-8 or exceeds the bound.
     */
    public static function text(#[SensitiveParameter] string $value, int $maximum = 4_096, int $minimum = 1): string
    {
        if (strlen($value) > $maximum * 4 || ($minimum > 0 && trim($value) === '')) {
            throw new InputException('Text is missing or too long.');
        }
        $length = preg_match_all('/./us', $value);
        if ($length === false || $length < $minimum || $length > $maximum) {
            throw new InputException('Text is missing, invalid or too long.');
        }

        return $value;
    }

    /**
     * Applies the same character limit to an optional field in typed input
     * and to a value inspected in the original saved JSON.
     *
     * @param mixed $value
     * @param int $maximum
     * @return string|null
     *
     * @throws InputException For non-text fields or values exceeding the limit.
     */
    public static function optionalText(#[SensitiveParameter] mixed $value, int $maximum): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            throw new InputException('Expected an optional text field.');
        }

        return self::text($value, $maximum, 0);
    }

    /**
     * Preserves the case of a two-letter country code in an exchange request.
     *
     * @param mixed $value
     * @return string|null
     *
     * @throws InputException For a supplied value other than two ASCII letters.
     */
    public static function country(#[SensitiveParameter] mixed $value): ?string
    {
        if ($value !== null && (!is_string($value) || preg_match('/\A[a-zA-Z]{2}\z/D', $value) !== 1)) {
            throw new InputException('The country must be a two-letter code.');
        }

        return $value;
    }

    /**
     * Ensures each agreement is an explicit boolean choice. An empty object
     * is valid, and a false choice must survive serialization.
     *
     * @param mixed $value
     * @return stdClass
     *
     * @throws InputException For lists, null or non-boolean values.
     */
    public static function agreements(#[SensitiveParameter] mixed $value): stdClass
    {
        if (!$value instanceof stdClass) {
            throw new InputException('Expected an object of agreement choices.');
        }
        foreach (get_object_vars($value) as $checked) {
            if (!is_bool($checked)) {
                throw new InputException('Expected a boolean agreement choice.');
            }
        }

        return $value;
    }

    /**
     * Distinguishes an explicitly positive amount from an omitted withdrawal.
     * The payout service has tighter whole and fractional digit limits.
     *
     * @param mixed $value Untrusted JSON value or amount supplied by the caller.
     * @param bool $payout Enforces the base-balance precision envelope.
     * @return string Decimal text in the original scale.
     *
     * @throws InputException For JSON numbers, signs, exponents, zero or excessive payout precision.
     */
    public static function amount(#[SensitiveParameter] mixed $value, bool $payout = false): string
    {
        $pattern = $payout ? '/\A[0-9]{1,30}(?:\.[0-9]{1,18})?\z/D' : '/\A[0-9]+(?:\.[0-9]+)?\z/D';
        if (!is_string($value) || preg_match($pattern, $value) !== 1 || trim($value, '0.') === '') {
            throw new InputException('Provide a positive decimal string.');
        }

        return $value;
    }

    /**
     * Checks an optional keyed form before converting it to a JSON object.
     * Numeric keys and an explicitly empty object retain their intended shape.
     *
     * @param array<array-key, mixed>|null $value
     * @param int $limit Maximum number of top-level keys before object allocation.
     * @return stdClass|null An explicit object, or null when omitted.
     *
     * @throws InputException If the field count exceeds the selected limit.
     */
    public static function map(#[SensitiveParameter] ?array $value, int $limit = 50_000): ?stdClass
    {
        if ($value === null) {
            return null;
        }
        if (count($value) > $limit) {
            throw new InputException('Too many input fields.');
        }

        return (object) $value;
    }

    /**
     * Checks a list before it is used as a JSON array of tokens or file types.
     *
     * @param array<mixed> $values
     * @param int $limit Maximum number of strings permitted for the selected operation.
     * @param int $maximumLength Character limit for each individual value.
     * @return list<string>
     *
     * @throws InputException For sparse arrays, non-text entries or excessive item counts.
     */
    public static function strings(#[SensitiveParameter] array $values, int $limit = 1_024, int $maximumLength = 4_096): array
    {
        if (count($values) > $limit || !array_is_list($values)) {
            throw new InputException('Invalid string list shape or size.');
        }
        $items = [];
        foreach ($values as $value) {
            if (!is_string($value)) {
                throw new InputException('Expected text in the list.');
            }
            $items[] = self::text($value, $maximumLength);
        }

        return $items;
    }
}
