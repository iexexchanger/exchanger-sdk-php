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
        foreach ([$fields['route_id'] ?? null, $fields['direction_id'] ?? null, $snapshot?->route_id] as $candidate) {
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
     * Rejects missing text without trimming significant input bytes.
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
        if (strlen($value) > $maximum * 4 || trim($value) === '') {
            throw new InputException('Text is missing or too long.');
        }
        $length = preg_match_all('/./us', $value);
        if ($length === false || $length < $minimum || $length > $maximum) {
            throw new InputException('Text is missing, invalid or too long.');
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
     * @return list<string>
     *
     * @throws InputException For sparse arrays, non-text entries or excessive item counts.
     */
    public static function strings(#[SensitiveParameter] array $values, int $limit = 1_024): array
    {
        if (count($values) > $limit || !array_is_list($values)) {
            throw new InputException('Invalid string list shape or size.');
        }
        $items = [];
        foreach ($values as $value) {
            if (!is_string($value)) {
                throw new InputException('Expected text in the list.');
            }
            $items[] = self::text($value);
        }

        return $items;
    }
}
