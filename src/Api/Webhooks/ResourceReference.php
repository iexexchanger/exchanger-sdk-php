<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

/**
 * Identifies a resource that can be read through the authenticated API.
 */
final readonly class ResourceReference
{
    /**
     * Stores the values of this webhook payload.
     *
     * @param string|null $type
     * @param string|null $id
     */
    public function __construct(
        public ?string $type = null,
        public ?string $id = null,
    ) {
    }
}
