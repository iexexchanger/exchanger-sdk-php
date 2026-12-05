<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exception;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\SensitiveString;
use JsonSerializable;
use RuntimeException;
use SensitiveParameter;
use stdClass;

/**
 * Reports a structured rejection returned by the iEXExchanger API.
 * Application decisions should use errorCode, which is independent of the response locale.
 * Routine exception diagnostics never contain the server's localized message.
 * Exact server text requires explicit access.
 */
final class ApiException extends RuntimeException implements JsonSerializable
{
    public readonly string $errorCode;

    private SensitiveString $rawLocalizedMessage;

    private SensitiveString $rawErrorCode;

    /**
     * Preserves exact server values for explicit access while keeping the exception message independent of the response.
     *
     * @param string $message
     * @param string $errorCode The machine-readable error code, including codes added by newer servers.
     * @param stdClass|array{}|null $details The wire contract distinguishes an object, an empty list, and null.
     * @param ResponseMetadata $metadata
     */
    public function __construct(
        #[SensitiveParameter] string $message,
        #[SensitiveParameter] string $errorCode,
        #[SensitiveParameter] public readonly stdClass|array|null $details,
        #[SensitiveParameter] public readonly ResponseMetadata $metadata,
    ) {
        $this->rawLocalizedMessage = new SensitiveString($message);
        $this->rawErrorCode = new SensitiveString($errorCode);
        $this->errorCode = self::diagnosticValue($errorCode, 128);

        parent::__construct('The API rejected the request.', $metadata->httpStatus);
    }

    /**
     * Returns the exact localized text supplied by the API, including control characters.
     *
     * @return string
     */
    public function localizedMessage(): string
    {
        return $this->rawLocalizedMessage->reveal();
    }

    /**
     * Returns the exact machine-readable code supplied by the API.
     *
     * @return string
     */
    public function rawErrorCode(): string
    {
        return $this->rawErrorCode->reveal();
    }

    /**
     * Shows only response-independent fields in ordinary object diagnostics.
     *
     * @return array{message: string, httpStatus: int}
     */
    public function __debugInfo(): array
    {
        return ['message' => $this->getMessage(), 'httpStatus' => $this->metadata->httpStatus];
    }

    /**
     * Prevents JSON logging from traversing server-provided error details or metadata.
     *
     * @return array{message: string, httpStatus: int}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }

    /**
     * Escapes control bytes and limits the machine code exposed for explicit branching.
     *
     * @param string $value
     * @param int $maxCharacters
     * @return string
     */
    private static function diagnosticValue(#[SensitiveParameter] string $value, int $maxCharacters): string
    {
        $matched = preg_match('/\A.{0,'.$maxCharacters.'}/us', $value, $matches);
        $preview = $matched === 1 ? $matches[0] : substr($value, 0, $maxCharacters);
        $invalidUtf8 = $matched !== 1;
        $controls = $invalidUtf8 ? '/[\x00-\x1F\x7F-\xFF]/' : '/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]/u';
        $printable = preg_replace_callback(
            $controls,
            static fn (array $match): string => implode('', array_map(
                static fn (string $byte): string => '\\x'.strtoupper($byte),
                str_split(bin2hex($match[0]), 2),
            )),
            $preview,
        );

        return ($printable ?? '') . (strlen($value) > strlen($preview) ? '…' : '');
    }
}
