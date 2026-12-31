<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Exception;

use IEXExchanger\Sdk\Internal\Redacted;
use IEXExchanger\Sdk\Metadata;
use JsonSerializable;
use RuntimeException;
use SensitiveParameter;
use stdClass;

/**
 * Represents an explicit rejection in a v3 envelope. Treat all fields from the
 * server as untrusted data and use the exact code for application decisions.
 */
final class ApiException extends RuntimeException implements JsonSerializable
{
    use Redacted;

    /**
     * Preserves localized text, extension fields and the shape of empty details.
     * Routine exception logging only includes the fixed SDK message.
     *
     * @param string $errorCode Opaque machine code, including codes introduced by newer servers.
     * @param string $localizedMessage Unescaped text returned in the selected locale.
     * @param stdClass|list<mixed>|null $details Validation issues or other reason-specific fields.
     * @param Metadata $meta Response trace, HTTP status and retry hints.
     * @param stdClass $error Original error object including any future extension fields.
     */
    public function __construct(
        #[SensitiveParameter] public readonly string $errorCode,
        #[SensitiveParameter] public readonly string $localizedMessage,
        #[SensitiveParameter] public readonly stdClass|array|null $details,
        #[SensitiveParameter] public readonly Metadata $meta,
        #[SensitiveParameter] public readonly stdClass $error,
    ) {
        parent::__construct('The API rejected the request.');
    }
}
