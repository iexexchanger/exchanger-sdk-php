<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use InvalidArgumentException;
use IEXExchanger\Sdk\Api\Upload;
use IEXExchanger\Sdk\Internal\Http\MultipartBody;
use PHPUnit\Framework\TestCase;

/**
 * Keeps arbitrary upload bytes out of routine object diagnostics.
 */
final class UploadDiagnosticsTest extends TestCase
{
    /**
     * Redacts readable file data while preserving explicit and multipart bytes.
     */
    public function testUtf8ContentsAreRedactedWithoutChangingMultipartBytes(): void
    {
        $contents = 'private-upload-utf8-canary';
        $filename = 'passport-name-canary.pdf';
        $upload = new Upload($filename, $contents, 'application/pdf');

        self::assertDiagnosticsOmit($upload, [$filename, $contents]);
        self::assertSame($filename, $upload->filename);
        self::assertSame($contents, $upload->contents);

        $multipart = new MultipartBody($upload);
        self::assertSame(hash('sha256', $contents), $multipart->digest);
        self::assertStringContainsString($contents, $multipart->stream->getContents());
        $multipart->stream->close();
    }

    /**
     * Produces valid redacted JSON even when the file contains invalid UTF-8.
     */
    public function testBinaryContentsDoNotBreakGenericJsonDiagnostics(): void
    {
        $contents = "binary-upload-canary\0\xFF";
        $upload = new Upload('binary-name-canary.bin', $contents);

        self::assertDiagnosticsOmit($upload, ['binary-name-canary.bin', 'binary-upload-canary']);
        $encoded = json_encode($upload, JSON_THROW_ON_ERROR);
        $diagnostic = json_decode($encoded, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($diagnostic);
        self::assertArrayHasKey('size', $diagnostic);
        self::assertSame(strlen($contents), $diagnostic['size']);
        self::assertSame($contents, $upload->contents);
    }

    /**
     * Makes the caller-controlled explicit export boundary visible in tests.
     */
    public function testExplicitObjectExportsStillContainPublicBytes(): void
    {
        $upload = new Upload('file.txt', 'explicit-upload-canary');

        self::assertStringContainsString('explicit-upload-canary', var_export($upload, true));
        self::assertStringContainsString('explicit-upload-canary', serialize($upload));
    }

    /**
     * Keeps a rejected filename and file bytes out of validation traces.
     */
    public function testInvalidFilenameDoesNotExposeUploadArgumentsInTrace(): void
    {
        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            try {
                new Upload("invalid-name-canary\r", 'trace-file-bytes-canary');
                self::fail('A filename with a control character must be rejected.');
            } catch (InvalidArgumentException $exception) {
                $trace = print_r($exception->getTrace(), true);
                self::assertFalse(str_contains($trace, 'invalid-name-canary'));
                self::assertFalse(str_contains($trace, 'trace-file-bytes-canary'));
            }
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    /**
     * Checks all routine object diagnostics without printing the test canaries.
     *
     * @param Upload $upload
     * @param list<string> $privateValues
     * @return void
     */
    private static function assertDiagnosticsOmit(Upload $upload, array $privateValues): void
    {
        ob_start();
        var_dump($upload);
        $dump = (string) ob_get_clean();
        $diagnostics = [print_r($upload, true), $dump, json_encode($upload, JSON_THROW_ON_ERROR)];

        foreach ($diagnostics as $diagnostic) {
            foreach ($privateValues as $value) {
                self::assertFalse(str_contains($diagnostic, $value), 'Private upload data appeared in routine diagnostics.');
            }
        }
    }
}
