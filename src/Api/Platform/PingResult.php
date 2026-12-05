<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Platform;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Describes API availability and identifies the exchanger that answered a ping.
 */
final readonly class PingResult
{
    /**
     * Stores the values as supplied by the exchanger.
     *
     * @param string $status
     * @param string $siteName
     * @param string $time The server time as returned, including its UTC offset.
     */
    public function __construct(
        public string $status,
        public string $siteName,
        public string $time,
    ) {
    }

    /**
     * Maps the ping result from the API envelope to the public result object.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     *
     * @throws ProtocolException If a required ping field is missing or has the wrong type.
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        if (
            !$payload instanceof stdClass
            || !is_string($payload->status ?? null)
            || !is_string($payload->site_name ?? null)
            || !is_string($payload->time ?? null)
        ) {
            throw new ProtocolException('The API returned an invalid ping result.', $metadata);
        }

        return new self($payload->status, $payload->site_name, $payload->time);
    }
}
