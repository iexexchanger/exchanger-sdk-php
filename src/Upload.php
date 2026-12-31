<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use IEXExchanger\Sdk\Exception\InputException;
use JsonSerializable;
use SensitiveParameter;

/**
 * Carries a customer document from the application to a file upload operation.
 *
 * The destination determines what happens to the file. Commit an upload intent
 * for identity verification, attach a document to a route field, or send a
 * receipt for an existing order. Constructing this object performs no file or
 * network I/O. The caller supplies the bytes and chooses the destination.
 *
 * The API signs the content of the file part. Guzzle builds the multipart
 * message around those bytes. To recover an interrupted receipt upload, keep
 * the original name, media type and contents together with the operation key.
 * Reading the path again could pick up a different version of the document.
 *
 * @see Resources\Files::commit()
 * @see Resources\Files::attachField()
 * @see Resources\Payments::attachReceipt()
 */
final readonly class Upload implements JsonSerializable
{
    /**
     * Rejects filenames that would introduce new multipart fields or path
     * components. The operation enforces its configured size limit at dispatch.
     *
     * @param string $name Plain UTF-8 filename, never a filesystem path.
     * @param string $bytes Original file content used for both hashing and upload.
     * @param string $mediaType MIME type without parameters or additional headers.
     *
     * @throws InputException For an unsafe filename or malformed media type.
     */
    public function __construct(
        #[SensitiveParameter] public string $name,
        #[SensitiveParameter] public string $bytes,
        #[SensitiveParameter] public string $mediaType = 'application/octet-stream',
    ) {
        if (
            trim($name) === ''
            || strlen($name) > 255
            || in_array($name, ['.', '..'], true)
            || preg_match('~[\x00-\x1f\x7f"/\\\\]~u', $name) !== 0
        ) {
            throw new InputException('Expected a plain UTF-8 filename.');
        }
        if (preg_match('~\A[a-zA-Z0-9!#$&^_.+-]{1,127}/[a-zA-Z0-9!#$&^_.+-]{1,127}\z~', $mediaType) !== 1) {
            throw new InputException('Invalid upload media type.');
        }
    }

    /**
     * Reports the byte count without including private filenames or binary content.
     * Explicit field access still returns the supplied bytes unchanged.
     *
     * @return array{size:int}
     */
    public function __debugInfo(): array
    {
        return ['size' => strlen($this->bytes)];
    }

    /**
     * Keeps routine JSON logging safe for arbitrary binary input. The resulting
     * diagnostic contains only the size and cannot be used to replay the upload.
     *
     * @return array{size:int}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
