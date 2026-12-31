<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Webhooks;

use IEXExchanger\Sdk\Internal\Redacted;
use JsonSerializable;
use SensitiveParameter;

/**
 * Carries the event and its delivery attempt to a webhook handler.
 *
 * Obtain this object from Verifier::verify() after passing the original
 * HTTP headers and body. Record the event ID and the resulting business
 * change in the same transaction. If delivery is retried, the attempt number
 * and nonce change while the event ID stays the same.
 *
 * A test delivery can reproduce the shape of a real event. Check test before
 * dispatching work that changes an order, posts a ledger entry or contacts a
 * customer. The raw body can contain private data and requires explicit access.
 *
 * @see Verifier::verify()
 * @see EventData
 */
final readonly class Notification implements JsonSerializable
{
    use Redacted;

    public string $payloadVersion;

    /**
     * Keeps the original event time separate from the delivery clock.
     *
     * Use createdAt to order business events in a timeline. The verification
     * window applies to timestamp because retries can happen long after the
     * original event. Only trusted verifier output should reach a handler.
     *
     * @param string $id Stable event identifier for durable deduplication.
     * @param string $type Event name used to choose the handler.
     * @param string $createdAt Time the installation produced the event.
     * @param string $requestId Identifier of the originating API request.
     * @param string $correlationId Trace shared by related API operations.
     * @param EventData $data Subject reference and any recorded status change.
     * @param bool $test Whether this notification simulates an event.
     * @param string|null $sampleOf Event type represented by a test delivery.
     * @param int $attempt One-based delivery attempt for this endpoint.
     * @param int $timestamp Unix time at which the attempt was signed.
     * @param string $nonce Unique value signed with the current attempt.
     * @param string $raw Original bytes retained for inspecting extension fields.
     *
     * @internal Construction alone cannot prove that a signature is valid.
     */
    public function __construct(
        #[SensitiveParameter] public string $id,
        #[SensitiveParameter] public string $type,
        #[SensitiveParameter] public string $createdAt,
        #[SensitiveParameter] public string $requestId,
        #[SensitiveParameter] public string $correlationId,
        #[SensitiveParameter] public EventData $data,
        public bool $test,
        #[SensitiveParameter] public ?string $sampleOf,
        public int $attempt,
        public int $timestamp,
        #[SensitiveParameter] public string $nonce,
        #[SensitiveParameter] public string $raw,
    ) {
        $this->payloadVersion = 'v2';
    }
}
