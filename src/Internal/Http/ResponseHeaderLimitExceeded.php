<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use RuntimeException;

/**
 * Identifies a cURL transfer stopped by the raw response-header budget.
 *
 * @internal
 */
final class ResponseHeaderLimitExceeded extends RuntimeException
{
    /**
     * Reports the fixed header-limit failure without retaining raw input.
     */
    public function __construct()
    {
        parent::__construct('The API response headers exceed the client size limit.');
    }
}
