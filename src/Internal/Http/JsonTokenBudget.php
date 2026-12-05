<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use SensitiveParameter;

/**
 * Bounds the container and member count before JSON decoding allocates PHP objects.
 *
 * @internal
 */
final class JsonTokenBudget
{
    /**
     * Counts JSON structural characters outside quoted strings.
     *
     * Braces and brackets account for containers; commas and colons account for
     * collection entries and object members. Escaped quotes and backslashes do
     * not change string state. JSON syntax remains the decoder's responsibility.
     *
     * @param string $json The complete response bytes before decoding.
     * @param int $maximumTokens The maximum accepted structural character count.
     * @param ResponseMetadata $metadata HTTP context for a size rejection.
     * @return void
     *
     * @throws ProtocolException If the response exceeds its structural budget.
     */
    public static function assertWithinLimit(
        #[SensitiveParameter] string $json,
        int $maximumTokens,
        #[SensitiveParameter] ResponseMetadata $metadata,
    ): void {
        $insideString = false;
        $escaped = false;
        $tokens = 0;
        $length = strlen($json);

        for ($index = 0; $index < $length; $index++) {
            $character = $json[$index];
            if ($insideString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($character === '\\') {
                    $escaped = true;
                } elseif ($character === '"') {
                    $insideString = false;
                }

                continue;
            }

            if ($character === '"') {
                $insideString = true;

                continue;
            }

            if (str_contains('{}[],:', $character)) {
                $tokens++;
                if ($tokens > $maximumTokens) {
                    throw new ProtocolException('The API response exceeds the client JSON token limit.', $metadata);
                }
            }
        }
    }
}
