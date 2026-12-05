<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

/**
 * Carries an authenticated incoming event. Persist its ID to handle repeat deliveries.
 */
final readonly class Notification
{
    /**
     * Stores the values of this webhook payload.
     *
     * @param string $id
     * @param string $type
     * @param string $createdAt
     * @param string $requestId
     * @param string $correlationId
     * @param string $payloadVersion
     * @param NotificationData $data
     * @param bool|null $test
     * @param string|null $sampleOf
     */
    public function __construct(
        public string $id,
        public string $type,
        public string $createdAt,
        public string $requestId,
        public string $correlationId,
        public string $payloadVersion,
        public NotificationData $data,
        public ?bool $test = null,
        public ?string $sampleOf = null,
    ) {
    }
}
