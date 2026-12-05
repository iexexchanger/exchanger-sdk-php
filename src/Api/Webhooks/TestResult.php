<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;

/**
 * Contains a test event and the deliveries scheduled for it.
 */
final readonly class TestResult
{
    /**
     * Stores the values of this webhook result.
     *
     * @param TestEvent $event
     * @param list<TestDelivery> $deliveries
     */
    public function __construct(
        public TestEvent $event,
        public array $deliveries,
    ) {
    }

    /**
     * Hydrates the model from the corresponding response object.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $data = new Payload($payload, $metadata);

        return new self(
            TestEvent::fromPayload($data->object('event'), $metadata),
            $data->items('deliveries', TestDelivery::fromPayload(...)),
        );
    }
}
