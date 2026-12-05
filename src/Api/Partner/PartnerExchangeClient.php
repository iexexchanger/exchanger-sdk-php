<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Identifies the referred client associated with a partner exchange.
 */
final readonly class PartnerExchangeClient
{
    /**
     * @param int $id
     * @param string $name
     * @param string $email
     */
    public function __construct(public int $id, public string $name, public string $email)
    {
    }

    /**
     * Decodes the client identity without attaching unrelated account data.
     *
     * @internal
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            $payload->integer('id'),
            $payload->string('name'),
            $payload->string('email'),
        );
    }
}
