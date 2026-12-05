<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api;

use InvalidArgumentException;
use JsonSerializable;
use SensitiveParameter;

/**
 * Represents the exact bytes and metadata of the API's single multipart file.
 * Reuse the same upload when replaying an operation with its original key.
 */
final readonly class Upload implements JsonSerializable
{
    /**
     * Captures file bytes independently of the reader or path that supplied them.
     *
     * @param string $filename The 1–4,096-byte name to send in Content-Disposition.
     * @param string $contents The raw contents, including binary data.
     * @param string $contentType The file's media type, at most 255 bytes.
     *
     * @throws InvalidArgumentException If the filename or media type is unsafe in a multipart header.
     */
    public function __construct(
        #[SensitiveParameter] public string $filename,
        #[SensitiveParameter] public string $contents,
        public string $contentType = 'application/octet-stream',
    ) {
        if ($filename === '' || strlen($filename) > 4_096 || preg_match('/[\x00-\x1f\x7f]/', $filename) === 1) {
            throw new InvalidArgumentException('The upload filename must be 1–4,096 bytes and contain no HTTP control characters.');
        }

        if (strlen($contentType) > 255 || preg_match(";\A[A-Za-z0-9!#$%&'*+.^_\x60|~-]+/[A-Za-z0-9!#$%&'*+.^_\x60|~-]+\z;", $contentType) !== 1) {
            throw new InvalidArgumentException('The upload content type must be a media type without parameters.');
        }
    }

    /**
     * Keeps file names and contents out of routine diagnostic dumps.
     *
     * @return array{filename: string, contentType: string, size: int}
     */
    public function __debugInfo(): array
    {
        return ['filename' => '[REDACTED]', 'contentType' => $this->contentType, 'size' => strlen($this->contents)];
    }

    /**
     * Uses the redacted diagnostic shape for generic JSON serialization.
     *
     * Multipart requests still read the original public properties directly.
     *
     * @return array{filename: string, contentType: string, size: int}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
