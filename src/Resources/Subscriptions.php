<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Session;
use IEXExchanger\Sdk\Internal\Value;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Response;
use SensitiveParameter;

/**
 * The Subscriptions resource configures webhook destinations, event selections and signing
 * secrets. Creation and rotation expose a secret once. Keep it privately with the matching
 * destination and provision the receiver before relying on deliveries.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$subscriptions
 */
final readonly class Subscriptions
{
    /**
     * Uses the client's REST credentials to administer endpoints. A destination's signing
     * secret is returned to the caller and is never substituted for the REST signing key.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Reads the current webhook endpoints, subscribable event catalog and account limits.
     *
     * Use the published event names when creating or updating an endpoint. Inspect existing
     * URLs and statuses before repeating a registration whose response was lost. Listing
     * displays fingerprints without revealing the signing secrets.
     *
     * @param Options|null $options
     * @return Response<Model\Subscriptions>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Endpoint discovery requires the webhook read scope.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Subscriptions::subscribe()
     */
    public function list(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SubscriptionsList,
            Model\Subscriptions::decode(...),
            options: $options,
        );
    }

    /**
     * Registers an HTTPS receiver for a selected set of events.
     *
     * Supply a name, destination and event keys from the catalog. Store the returned endpoint
     * ID and one-time signing secret together. On an uncertain response, check the existing
     * subscriptions before registering another destination. Ordinary reads cannot recover the
     * secret.
     *
     * @param Input\Subscription $input Receiver name, HTTPS URL, event selection and optional v2 payload
     *     version.
     * @param Options|null $options
     * @return Response<Model\SubscriptionSecret>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException A disallowed destination or subscription limit can
     *     prevent registration.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Subscriptions::list()
     */
    public function subscribe(
        #[SensitiveParameter] Input\Subscription $input,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SubscriptionsSubscribe,
            Value::field('endpoint', Model\SubscriptionSecret::decode(...)),
            json: $input->json($this->session->maxRequestBodyBytes()),
            options: $options,
        );
    }

    /**
     * Queues an api.test notification and reports the event and scheduled delivery IDs.
     *
     * Select a sample event type and optionally restrict it to one endpoint. The deliveries
     * list may be empty if nothing matches. Scheduling succeeds independently of receiver
     * acknowledgement. Check delivery history before queuing another sample.
     *
     * @param Input\TestNotification|null $input Optional destination, sample event type and payload. Null
     *     selects the installation defaults.
     * @param Options|null $options
     * @return Response<Model\WebhookTestResult>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The installation can reject an unknown endpoint or
     *     unsupported sample type.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Notifications::deliveries()
     */
    public function test(
        #[SensitiveParameter] ?Input\TestNotification $input = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SubscriptionsTest,
            Model\WebhookTestResult::decode(...),
            json: $input?->json($this->session->maxRequestBodyBytes()),
            options: $options,
        );
    }

    /**
     * Reads the configuration and delivery health of a registered endpoint by ID.
     *
     * Compare the URL, subscribed events and status with the intended settings after an
     * update. The fingerprint can help identify the installed secret, but the response cannot
     * be used to reconstruct that secret.
     *
     * @param string $webhook Endpoint UUID from the subscription list.
     * @param Options|null $options
     * @return Response<Model\WebhookEndpoint>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The endpoint must belong to the integration whose
     *     credentials are in use.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Subscriptions::update()
     */
    public function get(
        #[SensitiveParameter] string $webhook,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SubscriptionsGet,
            Value::field('endpoint', Model\WebhookEndpoint::decode(...)),
            path: ['webhook' => Guard::webhookReference($webhook)],
            options: $options,
        );
    }

    /**
     * Applies a partial change to an existing receiver and returns the updated endpoint.
     *
     * Provide only the properties that should change. Verify the returned destination, event
     * selection and status. If the reply is interrupted, read the endpoint before repeating a
     * change that affects future deliveries.
     *
     * @param string $webhook Endpoint UUID from the subscription list.
     * @param Input\ChangeSubscription $input Nonempty patch containing only the endpoint settings to
     *     replace.
     * @param Options|null $options
     * @return Response<Model\WebhookEndpoint>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The installation can reject a disabled destination
     *     or unsupported event selection.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Subscriptions::get()
     */
    public function update(
        #[SensitiveParameter] string $webhook,
        #[SensitiveParameter] Input\ChangeSubscription $input,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SubscriptionsUpdate,
            Value::field('endpoint', Model\WebhookEndpoint::decode(...)),
            path: ['webhook' => Guard::webhookReference($webhook)],
            json: $input->json($this->session->maxRequestBodyBytes()),
            options: $options,
        );
    }

    /**
     * Deletes the selected webhook endpoint and reports its ID and deletion flag.
     *
     * Confirm the destination ID before removal. Already received events remain the consumer's
     * responsibility. If the request times out, reconcile against the endpoint list before
     * attempting another deletion.
     *
     * @param string $webhook Endpoint UUID from the subscription list.
     * @param Options|null $options
     * @return Response<Model\Removal>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException A previously removed endpoint can leave no matching
     *     subscription to delete.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Subscriptions::list()
     */
    public function unsubscribe(
        #[SensitiveParameter] string $webhook,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SubscriptionsUnsubscribe,
            Model\Removal::decode(...),
            path: ['webhook' => Guard::webhookReference($webhook)],
            options: $options,
        );
    }

    /**
     * Replaces the signing secret for one endpoint and returns the new secret once.
     *
     * Update the receiver's secret store for that endpoint and verify a test delivery. A lost
     * response can leave the endpoint using a different secret. Inspect its fingerprint and
     * coordinate recovery before issuing another rotation.
     *
     * @param string $webhook Endpoint UUID from the subscription list.
     * @param Options|null $options
     * @return Response<Model\SubscriptionSecret>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Rotation requires write permission for the
     *     specified endpoint.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException The receiver may need a new signing secret
     *     even if no response arrived.
     *
     * @see Notifications::verifier()
     */
    public function rotateSecret(
        #[SensitiveParameter] string $webhook,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SubscriptionsRotateSecret,
            Value::field('endpoint', Model\SubscriptionSecret::decode(...)),
            path: ['webhook' => Guard::webhookReference($webhook)],
            options: $options,
        );
    }
}
