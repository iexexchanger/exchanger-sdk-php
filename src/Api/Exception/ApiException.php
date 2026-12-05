<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exception;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use RuntimeException;
use stdClass;

/**
 * Reports a structured rejection returned by the iEXExchanger API.
 * Application decisions should use errorCode, which is independent of the response locale.
 */
final class ApiException extends RuntimeException
{
    /**
     * Preserves the localized error message and any structured details provided by the server.
     *
     * @param string $message
     * @param string $errorCode The machine-readable error code, including codes added by newer servers.
     * @param stdClass|array{}|null $details The wire contract distinguishes an object, an empty list, and null.
     * @param ResponseMetadata $metadata
     */
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly stdClass|array|null $details,
        public readonly ResponseMetadata $metadata,
    ) {
        parent::__construct($message, $metadata->httpStatus);
    }
}
