<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;
use stdClass;

/**
 * Combines identity, card, and file requirements for a route or an existing order.
 */
final readonly class VerificationRequirements
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int|null $routeId
     * @param stdClass|null $order
     * @param IdentityRule $identity
     * @param CardRule $card
     * @param stdClass|null $files
     */
    public function __construct(
        public ?int $routeId,
        public ?stdClass $order,
        public IdentityRule $identity,
        public CardRule $card,
        public ?stdClass $files,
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
            routeId: $payload->nullableInteger('route_id'),
            order: $payload->nullableObject('order'),
            identity: IdentityRule::fromPayload($payload->value('identity'), $metadata),
            card: CardRule::fromPayload($payload->value('card'), $metadata),
            files: $payload->nullableObject('files'),
        );
    }
}
