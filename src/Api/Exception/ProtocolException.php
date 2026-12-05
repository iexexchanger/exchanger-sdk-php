<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exception;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use RuntimeException;
use SensitiveParameter;

/**
 * Reports an HTTP response that cannot be interpreted as a valid API response.
 * Metadata remains available when a reverse proxy returns an unexpected body.
 */
final class ProtocolException extends RuntimeException
{
    /**
     * Associates a response-safe failure description with the observed HTTP metadata.
     *
     * @param string $message
     * @param ResponseMetadata $metadata
     */
    public function __construct(string $message, #[SensitiveParameter] public readonly ResponseMetadata $metadata)
    {
        parent::__construct($message, $metadata->httpStatus);
    }
}
