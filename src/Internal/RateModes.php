<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use IEXExchanger\Sdk\Exception\ProtocolException;
use SensitiveParameter;
use stdClass;

/**
 * Keeps the catalog's rate choices and the calculated prices keyed by the
 * same two names. The input validator uses the same spelling as the response
 * decoder, while reporting malformed caller input separately.
 *
 * @internal
 */
final class RateModes
{
    /**
     * Tests a value before any conversion. A numeric or localized label cannot
     * select a pricing mode on a draft or identify one in a response.
     *
     * @param mixed $value
     * @phpstan-assert-if-true 'fixed'|'floating' $value
     */
    public static function accepts(#[SensitiveParameter] mixed $value): bool
    {
        return $value === 'fixed' || $value === 'floating';
    }

    /**
     * Reads a non-null mode from a route default, a calculation or a form
     * option. The enclosing record decides whether absence is meaningful.
     *
     * @param mixed $value
     * @return 'fixed'|'floating'
     *
     * @throws ProtocolException If the API returns an unsupported selection.
     */
    public static function name(#[SensitiveParameter] mixed $value): string
    {
        if (!self::accepts($value)) {
            throw new ProtocolException('Expected a fixed or floating rate mode.');
        }

        return $value;
    }

    /**
     * Enforces the closed set of fields on a catalog rate or mode record.
     * The enclosing map already identifies the mode, so a nested selector
     * would leave two competing descriptions of the customer's choice.
     *
     * @param stdClass $record
     * @param string ...$allowed
     * @return void
     *
     * @throws ProtocolException When the API adds a field outside the rate contract.
     */
    public static function checkFields(#[SensitiveParameter] stdClass $record, string ...$allowed): void
    {
        if (array_diff(array_keys(get_object_vars($record)), $allowed) !== []) {
            throw new ProtocolException('Unexpected field in a rate record.');
        }
    }

    /**
     * Decodes either an empty JSON object or the complete pair of named modes.
     * A route that advertises a choice must describe both fees. A base rate
     * can be unavailable even when the quote has a selected mode.
     *
     * @template T of Record
     * @param mixed $value Wire object, with the mode name carried by its key.
     * @param callable(mixed): T $decode Decoder for a route fee or a calculated price.
     * @param bool|null $selectable Route flag when supplied by the catalog.
     * @return array{}|array{fixed:T, floating:T}
     *
     * @throws ProtocolException If a list, a partial pair or an inconsistent route is returned.
     */
    public static function decode(#[SensitiveParameter] mixed $value, callable $decode, ?bool $selectable = null): array
    {
        $modes = get_object_vars(Value::object($value));
        if ($selectable !== null && $selectable !== ($modes !== [])) {
            throw new ProtocolException('The rate choices conflict with route availability.');
        }
        if ($modes === []) {
            return [];
        }
        if (count($modes) !== 2 || !isset($modes['fixed'], $modes['floating'])) {
            throw new ProtocolException('Expected both named rate modes.');
        }

        return [
            'fixed' => $decode($modes['fixed']),
            'floating' => $decode($modes['floating']),
        ];
    }
}
