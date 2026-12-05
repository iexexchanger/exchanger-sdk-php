<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api;

/**
 * Combines an operation result with the server message and HTTP metadata.
 *
 * @template TResult
 */
final readonly class Response
{
    /**
     * Wraps the decoded operation result without changing the server message.
     *
     * @param TResult $result
     * @param string $message The server's localized success message.
     * @param ResponseMetadata $metadata
     */
    public function __construct(
        public mixed $result,
        public string $message,
        public ResponseMetadata $metadata,
    ) {
    }
}
