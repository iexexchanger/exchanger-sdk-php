<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use Generator;
use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Session;
use IEXExchanger\Sdk\Internal\Traversal;
use IEXExchanger\Sdk\Internal\Value;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Page;
use IEXExchanger\Sdk\Response;
use IEXExchanger\Sdk\Webhooks\Verifier;
use SensitiveParameter;

/**
 * The Notifications resource links webhook events to individual deliveries and authenticates
 * inbound payloads. One event can reach multiple destinations and one delivery can have
 * several attempts. Deduplicate business work by the verified event ID.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$notifications
 */
final readonly class Notifications
{
    /**
     * Uses the account session only for delivery history and retry requests. Local signature
     * verification requires the individual receiver's secret and performs no network activity.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Constructs a local verifier for a single receiver's signing secret without using REST
     * credentials.
     *
     * Supply the secret returned at subscription creation or rotation. Authenticate the
     * original body bytes and all signed header values before processing a notification.
     * Reject failed verification and deduplicate successful deliveries by event ID. A blank
     * secret is invalid.
     *
     * @param string $secret Subscription signing secret exactly as issued for this receiver.
     * @return Verifier Local authenticator bound to this endpoint.
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException If the signing secret is blank.
     *
     * @see Subscriptions::rotateSecret()
     */
    public function verifier(#[SensitiveParameter] string $secret): Verifier
    {
        return new Verifier($secret);
    }

    /**
     * Reads a page of webhook events matching resource, type, status or trace filters.
     *
     * Use event IDs to correlate a resource change with all its scheduled deliveries. The
     * number of deliveries is separate from the number of business events. Reading this list
     * schedules no additional notifications.
     *
     * @param Page|null $query Event filters and page position for the activity period under review.
     * @param Options|null $options
     * @return Response<list<Model\WebhookEvent>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Invalid resource or event filters can prevent a
     *     history search.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Notifications::event()
     */
    public function events(
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::NotificationsEvents,
            Value::field('events', Value::listOf(Model\WebhookEvent::decode(...), $query->perPage ?? Page::MAX_SIZE)),
            query: $query?->parameters() ?? [],
            options: $options,
        );
    }

    /**
     * Traverses webhook events on demand for a fixed resource or time selection.
     *
     * Choose a positive page budget and commit each group of event IDs before advancing the
     * checkpoint. A missing or repeated continuation fails the scan. Stop early when the
     * target event is found. Handle API and transport failures while iterating over events()
     * responses.
     *
     * @param int $maxPages Positive upper bound on requests issued while iterating.
     * @param Page|null $query Starting event window with the original resource, type and trace filters.
     * @param Options|null $options Trace and locale settings retained for each page request.
     * @return Generator<int, Response<list<Model\WebhookEvent>>, void, void>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException A page budget of at least one is required.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException The server supplied an inconsistent
     *     continuation.
     *
     * @see Notifications::events()
     */
    public function eventPages(
        int $maxPages,
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Generator {
        return Traversal::pages($this->events(...), $maxPages, $query, $options);
    }

    /**
     * Retrieves a recorded webhook event and its associated delivery information by event ID.
     *
     * Inspect the resource and correlation identifiers to trace the originating API action. An
     * event can have more than one delivery. Use the destination-specific delivery ID for
     * troubleshooting or retrying a single notification.
     *
     * @param string $event Event UUID shared by associated deliveries.
     * @param Options|null $options
     * @return Response<Model\WebhookEvent>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The event must be visible to the authenticated
     *     integration.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Notifications::delivery()
     */
    public function event(
        #[SensitiveParameter] string $event,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::NotificationsEvent,
            Value::field('event', Model\WebhookEvent::decode(...)),
            path: ['event' => Guard::webhookReference($event)],
            options: $options,
        );
    }

    /**
     * Lists delivery records matching an endpoint, event, status or correlation ID.
     *
     * Check the current attempt and next retry time when diagnosing a failed destination. A
     * scheduled retry can already exist. This read does not start a new attempt or change the
     * receiver configuration.
     *
     * @param Page|null $query Supply a single UUID for each endpoint_id or event_id filter.
     * @param Options|null $options
     * @return Response<list<Model\WebhookDelivery>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The server can reject unsupported attempt filters.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Notifications::delivery()
     */
    public function deliveries(
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        $parameters = $query?->parameters() ?? [];
        $filters = $parameters['filter'] ?? [];
        if (is_array($filters)) {
            foreach (['endpoint_id', 'event_id'] as $field) {
                if (isset($filters[$field])) {
                    Guard::webhookReference($filters[$field]);
                }
            }
        }

        return $this->session->request(
            Operation::NotificationsDeliveries,
            Value::field('deliveries', Value::listOf(Model\WebhookDelivery::decode(...), $query->perPage ?? Page::MAX_SIZE)),
            query: $parameters,
            options: $options,
        );
    }

    /**
     * Iterates through the selected delivery records under a positive request budget.
     *
     * Keep the same endpoint and status filters across pages. Process each delivery's attempts
     * before saving progress. If the iterator reports an error, retain the previous checkpoint
     * and avoid retrying deliveries based on an incomplete scan. Handle API and transport
     * failures while iterating over deliveries() responses.
     *
     * @param int $maxPages Positive upper bound on requests issued while iterating.
     * @param Page|null $query Initial delivery position and the conditions defining the diagnostic scan.
     * @param Options|null $options Trace and locale settings retained for each page request.
     * @return Generator<int, Response<list<Model\WebhookDelivery>>, void, void>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException A page budget of at least one is required.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException The server supplied an inconsistent
     *     continuation.
     *
     * @see Notifications::deliveries()
     */
    public function deliveryPages(
        int $maxPages,
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Generator {
        return Traversal::pages($this->deliveries(...), $maxPages, $query, $options);
    }

    /**
     * Looks up one delivery by ID and reports its attempts, receiver response and retry state.
     *
     * Inspect the latest HTTP status, recorded error and any retry restriction before
     * requesting another attempt. A remote response body can contain private diagnostic data.
     * Keep it out of routine logs.
     *
     * @param string $delivery UUID of the delivery to this particular destination.
     * @param Options|null $options
     * @return Response<Model\WebhookDelivery>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The identifier must reference an accessible
     *     delivery rather than its parent event.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Notifications::retry()
     */
    public function delivery(
        #[SensitiveParameter] string $delivery,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::NotificationsDelivery,
            Value::field('delivery', Model\WebhookDelivery::decode(...)),
            path: ['delivery' => Guard::webhookReference($delivery)],
            options: $options,
        );
    }

    /**
     * Requests another attempt for a specific delivery and returns its updated state.
     *
     * Inspect the retry restriction first. An archived protocol can produce HTTP 409 with
     * reason protocol_retired. A successful request does not prove receipt. Check the delivery
     * again after a timeout and deduplicate by event ID at the receiver.
     *
     * @param string $delivery UUID of the delivery to this particular destination.
     * @param Options|null $options
     * @return Response<Model\WebhookDelivery>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException An archived delivery cannot be retried after its
     *     protocol is retired.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException A retry may already have been queued.
     *
     * @see Notifications::delivery()
     */
    public function retry(
        #[SensitiveParameter] string $delivery,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::NotificationsRetry,
            Value::field('delivery', Model\WebhookDelivery::decode(...)),
            path: ['delivery' => Guard::webhookReference($delivery)],
            options: $options,
        );
    }
}
