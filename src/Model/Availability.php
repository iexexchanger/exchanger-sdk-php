<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Confirms which installation answered a health check.
 *
 * Compare the reported server time with the application clock when diagnosing
 * timestamp errors.
 *
 * @see \IEXExchanger\Sdk\Resources\System::authenticate()
 * @see \IEXExchanger\Sdk\Resources\System::check()
 */
final readonly class Availability extends Record
{
    public string $status;

    public string $siteName;

    public string $time;

    /**
     * Requires status, site_name and time in the ping response.
     *
     * The server time stays in its original text form so decoding preserves any offset
     * and fractional seconds.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->status = Value::text($raw->status ?? null);
        $this->siteName = Value::text($raw->site_name ?? null);
        $this->time = Value::text($raw->time ?? null);
    }
}
