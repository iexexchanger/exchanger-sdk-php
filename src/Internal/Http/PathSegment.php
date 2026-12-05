<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use InvalidArgumentException;
use SensitiveParameter;

/**
 * Encodes one opaque identifier without allowing URL escaping to multiply unbounded input.
 *
 * @internal
 */
final class PathSegment
{
    public const int MAX_INPUT_BYTES = 4_096;

    public const int MAX_ENCODED_BYTES = 8_192;

    /**
     * Preserves rawurlencode's wire representation after checking both source and escaped byte counts.
     *
     * @param string|int $identifier The exact public identifier supplied to an SDK operation.
     * @return string
     *
     * @throws InvalidArgumentException If the identifier is a navigation segment or exceeds a byte budget.
     */
    public static function encode(#[SensitiveParameter] string|int $identifier): string
    {
        $value = (string) $identifier;
        if ($value === '.' || $value === '..') {
            throw new InvalidArgumentException('The API path identifier must not be a navigation segment.');
        }

        $length = strlen($value);
        if ($length > self::MAX_INPUT_BYTES) {
            throw new InvalidArgumentException('The API path identifier exceeds the client size limit.');
        }

        $encodedBytes = 0;
        for ($index = 0; $index < $length; $index++) {
            $byte = ord($value[$index]);
            $unreserved = ($byte >= 0x30 && $byte <= 0x39)
                || ($byte >= 0x41 && $byte <= 0x5a)
                || ($byte >= 0x61 && $byte <= 0x7a)
                || in_array($byte, [0x2d, 0x2e, 0x5f, 0x7e], true);

            $encodedBytes += $unreserved ? 1 : 3;
            if ($encodedBytes > self::MAX_ENCODED_BYTES) {
                throw new InvalidArgumentException('The API path identifier exceeds the client size limit.');
            }
        }

        return rawurlencode($value);
    }
}
