<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use SensitiveParameter;

/**
 * Normalizes mathematically integral JSON numbers for webhook status validation.
 * A direct float conversion could round an invalid fraction to a valid integer.
 * This pass is used only for interpreting verified webhook fields. Authentication
 * always covers the untouched request body.
 *
 * @internal
 */
final class WebhookNumbers
{
    /**
     * Scans already validated JSON, leaving all strings intact. Invalid numeric
     * status values become false so field validation rejects them. The verifier
     * retains the original bytes separately for all extensions.
     *
     * @param string $body Authenticated UTF-8 JSON with syntax already checked.
     * @return string A decoding copy with exact integer status tokens or a rejected type.
     */
    public static function normalize(#[SensitiveParameter] string $body): string
    {
        $position = 0;
        $output = '';
        $length = strlen($body);
        $quoted = false;
        $start = 0;
        while ($position < $length) {
            $position += strcspn($body, $quoted ? '"\\' : '"-0123456789', $position);
            if ($position === $length) {
                break;
            }
            if ($body[$position] === '"') {
                $quoted = !$quoted;
                $position++;
            } elseif ($quoted) {
                $position += 2;
            } else {
                $size = strspn($body, '-0123456789.eE+', $position);
                $output .= substr($body, $start, $position - $start);
                $output .= self::integer(substr($body, $position, $size));
                $position += $size;
                $start = $position;
            }
        }

        return $output.substr($body, $start);
    }

    /**
     * Moves the decimal point using digit counts. Expansion is capped before
     * allocating zeros, including for very large exponents. Trailing zeros may
     * cancel a negative exponent without introducing a fractional component.
     *
     * @param string $token One complete JSON numeric literal outside any string.
     * @return string Signed integer within the safe range or the JSON false token.
     */
    private static function integer(#[SensitiveParameter] string $token): string
    {
        $negative = $token[0] === '-';
        $parts = explode('e', strtolower(ltrim($token, '-')));
        $mantissa = explode('.', $parts[0]);
        $fraction = $mantissa[1] ?? '';
        $digits = ltrim($mantissa[0].$fraction, '0');
        if ($digits === '') {
            return '0';
        }
        $significant = rtrim($digits, '0');
        $exponent = (int) ($parts[1] ?? '0');
        $shift = $exponent - strlen($fraction) + strlen($digits) - strlen($significant);
        if ($shift < 0 || $shift > 16 || strlen($significant) + $shift > 16) {
            return 'false';
        }
        $number = $significant.str_repeat('0', $shift);
        if ((int) $number > 9_007_199_254_740_991) {
            return 'false';
        }

        return ($negative ? '-' : '').$number;
    }
}
