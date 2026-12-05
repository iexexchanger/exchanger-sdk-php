<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exception;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use JsonSerializable;
use RuntimeException;
use SensitiveParameter;

/**
 * Reports an HTTP response that cannot be interpreted as a valid API response.
 * Metadata remains available when a reverse proxy returns an unexpected body.
 * Object and JSON diagnostics omit that metadata and the detailed description.
 */
final class ProtocolException extends RuntimeException implements JsonSerializable
{
    /**
     * Associates a response-safe failure description with the observed HTTP metadata.
     *
     * @param string $message
     * @param ResponseMetadata $metadata
     */
    public function __construct(#[SensitiveParameter] string $message, #[SensitiveParameter] public readonly ResponseMetadata $metadata)
    {
        parent::__construct($message, $metadata->httpStatus);
    }

    /**
     * Omits server metadata and arbitrary detail text from routine object diagnostics.
     *
     * @return array{message: string, httpStatus: int}
     */
    public function __debugInfo(): array
    {
        return ['message' => 'The API response could not be decoded.', 'httpStatus' => $this->metadata->httpStatus];
    }

    /**
     * Prevents JSON logging from traversing response headers and envelope fields.
     *
     * @return array{message: string, httpStatus: int}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
