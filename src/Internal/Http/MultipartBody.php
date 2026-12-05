<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use GuzzleHttp\Psr7\Utils;
use IEXExchanger\Sdk\Api\Upload;
use LogicException;
use Psr\Http\Message\StreamInterface;
use SensitiveParameter;
use Throwable;

/**
 * Streams one-file multipart framing without a second in-memory file copy.
 *
 * @internal
 */
final readonly class MultipartBody
{
    public StreamInterface $stream;

    public string $contentType;

    public string $digest;

    /**
     * Generates a fresh MIME boundary and hashes only the exact file bytes.
     * The temporary stream spills large uploads to disk and remains seekable
     * for PSR-18 clients that need to replay the request body.
     *
     * @param Upload $upload
     *
     * @throws LogicException If a complete multipart stream cannot be prepared.
     */
    public function __construct(#[SensitiveParameter] Upload $upload)
    {
        $boundary = 'iexexchanger-'.bin2hex(random_bytes(18));
        $filename = addcslashes($upload->filename, '"\\');
        $this->contentType = 'multipart/form-data; boundary='.$boundary;
        $stream = null;
        try {
            $stream = Utils::streamFor();
            self::write($stream, "--$boundary\r\n"
                ."Content-Disposition: form-data; name=\"file\"; filename=\"$filename\"\r\n"
                ."Content-Type: $upload->contentType\r\n\r\n");

            $size = strlen($upload->contents);
            for ($offset = 0; $offset < $size; $offset += 8_192) {
                self::write($stream, substr($upload->contents, $offset, 8_192));
            }

            self::write($stream, "\r\n--$boundary--\r\n");
            $stream->rewind();
        } catch (Throwable) {
            $stream?->close();

            throw new LogicException('The API upload stream could not be initialized.');
        }

        $this->stream = $stream;
        $this->digest = hash('sha256', $upload->contents);
    }

    /**
     * Writes each framing or file chunk completely, even if the stream accepts a partial write.
     *
     * @param StreamInterface $stream
     * @param string $bytes
     * @return void
     */
    private static function write(#[SensitiveParameter] StreamInterface $stream, #[SensitiveParameter] string $bytes): void
    {
        $length = strlen($bytes);
        for ($offset = 0; $offset < $length;) {
            $written = $stream->write(substr($bytes, $offset));
            if ($written < 1) {
                throw new LogicException('The API upload stream accepted an incomplete write.');
            }

            $offset += $written;
        }
    }
}
