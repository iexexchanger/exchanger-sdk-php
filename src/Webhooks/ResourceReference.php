<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Webhooks;

use IEXExchanger\Sdk\Internal\Redacted;
use JsonSerializable;
use SensitiveParameter;

/**
 * Tells a webhook consumer where to look up the subject of an event.
 *
 * Read the resource type before choosing an SDK method. For an order,
 * pass the ID to the order resource as a string. A test notification can
 * arrive without a real subject, so check both fields before making a call.
 *
 * Several events can refer to the same subject. Use the notification ID
 * when recording which events have already been processed.
 *
 * @see Notification::$id
 * @see \IEXExchanger\Sdk\Resources\Orders::find()
 */
final readonly class ResourceReference implements JsonSerializable
{
    use Redacted;

    /**
     * Preserves the installation's reference without parsing its format.
     *
     * The two keys must exist in the signed body. Either value can be null
     * when the publisher has no corresponding record to expose.
     *
     * @param string|null $type Resource category used to select a lookup.
     * @param string|null $id Opaque identifier, including any leading zeroes.
     *
     * @internal The verifier reads both keys after authenticating the delivery.
     */
    public function __construct(
        #[SensitiveParameter] public ?string $type,
        #[SensitiveParameter] public ?string $id,
    ) {
    }
}
