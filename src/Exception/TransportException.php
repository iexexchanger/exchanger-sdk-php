<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Exception;

use RuntimeException;

/**
 * Indicates an incomplete HTTP exchange. The server may have committed a write.
 * Check the saved operation key before retrying and reuse the identical payload.
 */
final class TransportException extends RuntimeException
{
    /**
     * Reports a single failed attempt without chaining the lower-level exception.
     * A Guzzle handler may include the entire signed request in its error or trace,
     * so the original message and previous exception are deliberately omitted.
     */
    public function __construct()
    {
        parent::__construct('The HTTP exchange could not be completed.');
    }
}
