<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Exception;

use InvalidArgumentException;

/**
 * Identifies an invalid argument or missing configuration before a request
 * reaches the transport. Correct the local input before making another attempt.
 * Messages describe the rejected constraint without reflecting submitted values.
 */
final class InputException extends InvalidArgumentException
{
}
