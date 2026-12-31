<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Applies a partial destination update without resetting unspecified fields.
 * Secret rotation is a separate operation.
 */
final readonly class ChangeSubscription extends Body
{
    /**
     * Includes only explicitly selected values in the PATCH document.
     *
     * @param string|null $name Replacement label shown in the list of destinations.
     * @param string|null $url New HTTPS receiver for subsequent deliveries.
     * @param non-empty-list<string>|null $events
     * @param string|null $status Delivery state to apply, one of active, paused or disabled.
     *
     * @throws InputException When no change is supplied or the endpoint, event list or status is invalid.
     */
    public function __construct(
        #[SensitiveParameter] ?string $name = null,
        #[SensitiveParameter] ?string $url = null,
        #[SensitiveParameter] ?array $events = null,
        #[SensitiveParameter] ?string $status = null,
    ) {
        if ($name === null && $url === null && $events === null && $status === null) {
            throw new InputException('Specify at least one subscription change.');
        }
        parent::__construct([
            'name' => $name === null ? null : Guard::text($name, 80),
            'url' => $url === null ? null : Subscription::destination($url),
            'events' => $events === null ? null : Subscription::events($events),
            'status' => $status === null ? null : Guard::choice($status, ['active', 'paused', 'disabled']),
        ]);
    }
}
