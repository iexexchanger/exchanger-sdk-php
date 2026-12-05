<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use IEXExchanger\Sdk\Api\Upload;
use SensitiveParameter;

/**
 * Holds the wire representation of the one-file multipart API body.
 *
 * @internal
 */
final readonly class MultipartBody
{
    public string $bytes;

    public string $contentType;

    public string $digest;

    /**
     * Generates a fresh MIME boundary and calculates the hash of the file bytes alone.
     *
     * @param Upload $upload
     */
    public function __construct(#[SensitiveParameter] Upload $upload)
    {
        $boundary = 'iexexchanger-'.bin2hex(random_bytes(18));
        $filename = addcslashes($upload->filename, '"\\');
        $this->contentType = 'multipart/form-data; boundary='.$boundary;
        $this->bytes = "--$boundary\r\n"
            ."Content-Disposition: form-data; name=\"file\"; filename=\"$filename\"\r\n"
            ."Content-Type: $upload->contentType\r\n\r\n"
            .$upload->contents."\r\n--$boundary--\r\n";
        $this->digest = hash('sha256', $upload->contents);
    }
}
