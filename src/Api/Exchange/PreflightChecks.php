<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Separates local input validation from checks deferred until order creation.
 */
final readonly class PreflightChecks
{
    /**
     * Keeps the server's check states without restricting future status values.
     *
     * @param string $local
     * @param string $external
     */
    public function __construct(
        public string $local,
        public string $external,
    ) {
    }

    /**
     * Reads the two stable check fields from the preflight result.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $checks = ExchangePayload::object($payload, $metadata);

        return new self(
            local: ExchangePayload::string($checks->local ?? null, 'local', $metadata),
            external: ExchangePayload::string($checks->external ?? null, 'external', $metadata),
        );
    }
}
