<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exception;

use RuntimeException;

/**
 * Reports a failed HTTP exchange without exposing the underlying request or its headers.
 */
final class TransportException extends RuntimeException
{
}
