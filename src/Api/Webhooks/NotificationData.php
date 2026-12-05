<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

/**
 * Contains the compact resource reference and optional status transition.
 */
final readonly class NotificationData
{
    /**
     * Stores the values of this webhook payload.
     *
     * @param ResourceReference $resource
     * @param int|null $fromStatus
     * @param int|null $toStatus
     */
    public function __construct(
        public ResourceReference $resource,
        public ?int $fromStatus = null,
        public ?int $toStatus = null,
    ) {
    }
}
