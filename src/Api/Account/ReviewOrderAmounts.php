<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Contains the exact incoming and outgoing amounts disclosed to the order owner.
 */
final readonly class ReviewOrderAmounts
{
    /**
     * @param string $give
     * @param string $receive
     */
    public function __construct(public string $give, public string $receive)
    {
    }

    /**
     * Decodes monetary amounts without passing them through floating point.
     *
     * @internal
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self($payload->decimal('give'), $payload->decimal('receive'));
    }
}
