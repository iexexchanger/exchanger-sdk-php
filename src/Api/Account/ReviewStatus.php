<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes the published or moderation state of a review.
 */
final readonly class ReviewStatus
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param string $name
     * @param bool $published
     */
    public function __construct(
        public int $id,
        public string $name,
        public bool $published,
    ) {
    }

    /**
     * Decodes the result without interpreting server-owned identifiers or presentation values.
     *
     * @internal
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            id: $payload->integer('id'),
            name: $payload->string('name'),
            published: $payload->boolean('is_published'),
        );
    }
}
