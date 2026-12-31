<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Webhooks;

use IEXExchanger\Sdk\Internal\Redacted;
use JsonSerializable;
use SensitiveParameter;

/**
 * Links a verified notification to the object that changed on the exchanger.
 *
 * For an order.status_changed event, resource.id identifies the order and
 * the two status codes describe the transition recorded when the event was
 * created. Another transition may have occurred before this delivery arrived.
 * Use the order reference to read the current state before taking an action
 * that depends on the order still being in that state.
 *
 * Events about other changes may carry only a resource reference. Check
 * each status for null before using it as a key in the status dictionary.
 * A missing code says nothing about the order's current state.
 *
 * @see Notification::$type
 * @see \IEXExchanger\Sdk\Resources\Orders::summary()
 * @see \IEXExchanger\Sdk\Resources\History::statuses()
 */
final readonly class EventData implements JsonSerializable
{
    use Redacted;

    /**
     * Stores the signed values exactly as the verifier interpreted them.
     *
     * The verifier rejects malformed status fields before calling this
     * constructor. A receiver can therefore distinguish a supplied numeric
     * zero from an event that did not report that side of the transition.
     *
     * @param ResourceReference $resource Object identified by the event.
     * @param int|null $fromStatus Previous status ID, if the sender included it.
     * @param int|null $toStatus Status ID assigned by the recorded transition.
     *
     * @internal Receive this object through Verifier::verify().
     */
    public function __construct(
        #[SensitiveParameter] public ResourceReference $resource,
        public ?int $fromStatus,
        public ?int $toStatus,
    ) {
    }
}
