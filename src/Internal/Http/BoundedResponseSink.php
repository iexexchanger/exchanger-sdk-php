<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use GuzzleHttp\Psr7\StreamDecoratorTrait;
use GuzzleHttp\Psr7\Utils;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

/**
 * Stops a default Guzzle transfer before more than the configured raw entity
 * bytes can be written to its per-request temporary stream.
 *
 * @internal
 */
final class BoundedResponseSink implements StreamInterface
{
    use StreamDecoratorTrait;

    private StreamInterface $stream;

    private int $written = 0;

    private bool $exceeded = false;

    /**
     * Opens a private temporary stream for one HTTP response.
     *
     * @param int $maximumBytes
     */
    public function __construct(private readonly int $maximumBytes)
    {
        $this->stream = Utils::streamFor(Utils::tryFopen('php://temp', 'w+'));
    }

    /**
     * Refuses an oversized chunk before writing any of its bytes.
     *
     * @param string $string
     * @return int
     *
     * @throws RuntimeException If this chunk would exceed the configured body limit.
     */
    public function write($string): int
    {
        if (strlen($string) > $this->maximumBytes - $this->written) {
            $this->exceeded = true;

            throw new RuntimeException('The API response body exceeds the client size limit.');
        }

        $written = $this->stream->write($string);
        $this->written += $written;

        return $written;
    }

    /**
     * Reports whether a body chunk exceeded the limit during transfer.
     *
     * @return bool
     */
    public function exceeded(): bool
    {
        return $this->exceeded;
    }
}
