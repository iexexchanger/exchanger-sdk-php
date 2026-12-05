<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Response;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\PathSegment;
use SensitiveParameter;

/**
 * Manages webhook subscriptions, test events, and delivery history.
 */
final readonly class WebhooksClient
{
    private const string PATH = '/private/webhooks';

    /**
     * Connects webhook operations to the shared request executor.
     *
     * @internal
     *
     * @param Executor $executor
     */
    public function __construct(private Executor $executor)
    {
    }

    /**
     * Lists subscriptions and returns the event catalog and endpoint limits.
     *
     * @param RequestOptions|null $options
     * @return Response<ListResult>
     */
    public function list(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request('GET', self::PATH, true, $options, ListResult::fromPayload(...));
    }

    /**
     * Reads the subscription configuration. Secrets appear in creation or rotation receipts.
     *
     * @param string $endpointId
     * @param RequestOptions|null $options
     * @return Response<EndpointResult>
     */
    public function get(#[SensitiveParameter] string $endpointId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request('GET', self::endpointPath($endpointId), true, $options, EndpointResult::fromPayload(...));
    }

    /**
     * Registers a subscription and returns its one-time signing secret.
     * Supply a caller-owned idempotency key to recover the same receipt after a timeout
     * while the installation retains its idempotency record. Save the secret securely:
     * a retry after that retention period can create a second subscription.
     *
     * @param CreateRequest $input
     * @param RequestOptions|null $options
     * @return Response<EndpointResult>
     */
    public function create(#[SensitiveParameter] CreateRequest $input, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            self::PATH,
            true,
            $options,
            EndpointResult::fromPayload(...),
            body: $input->toPayload(),
        );
    }

    /**
     * Changes only the supplied fields of an existing subscription.
     *
     * @param string $endpointId
     * @param UpdateRequest $input
     * @param RequestOptions|null $options
     * @return Response<EndpointResult>
     */
    public function update(#[SensitiveParameter] string $endpointId, #[SensitiveParameter] UpdateRequest $input, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'PATCH',
            self::endpointPath($endpointId),
            true,
            $options,
            EndpointResult::fromPayload(...),
            body: $input->toPayload(),
        );
    }

    /**
     * Revokes a subscription while retaining its delivery history.
     *
     * @param string $endpointId
     * @param RequestOptions|null $options
     * @return Response<DeleteResult>
     */
    public function delete(#[SensitiveParameter] string $endpointId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request('DELETE', self::endpointPath($endpointId), true, $options, DeleteResult::fromPayload(...));
    }

    /**
     * Replaces the subscription secret. Supply a caller-owned idempotency key
     * to recover the same secret after an ambiguous transport failure while the
     * installation retains its idempotency record. A late retry can rotate again.
     *
     * @param string $endpointId
     * @param RequestOptions|null $options
     * @return Response<EndpointResult>
     */
    public function rotateSecret(#[SensitiveParameter] string $endpointId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            self::endpointPath($endpointId).'/rotate-secret',
            true,
            $options,
            EndpointResult::fromPayload(...),
        );
    }

    /**
     * Queues an api.test event. The delivery list can be empty if no subscription matches.
     *
     * @param TestRequest|null $input
     * @param RequestOptions|null $options
     * @return Response<TestResult>
     */
    public function test(#[SensitiveParameter] ?TestRequest $input = null, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            self::PATH.'/test',
            true,
            $options,
            TestResult::fromPayload(...),
            body: $input?->toPayload(),
        );
    }

    /**
     * Lists events using the documented page or cursor parameters and event filters.
     *
     * @param array<string, mixed> $query
     * @param RequestOptions|null $options
     * @return Response<EventsResult>
     */
    public function listEvents(#[SensitiveParameter] array $query = [], #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request('GET', self::PATH.'/events', true, $options, EventsResult::fromPayload(...), $query);
    }

    /**
     * Reads a stored event with its delivery records.
     *
     * @param string $eventId
     * @param RequestOptions|null $options
     * @return Response<EventResult>
     */
    public function getEvent(#[SensitiveParameter] string $eventId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            self::PATH.'/events/'.PathSegment::encode($eventId),
            true,
            $options,
            EventResult::fromPayload(...),
        );
    }

    /**
     * Lists deliveries using the documented page or cursor parameters and delivery filters.
     *
     * @param array<string, mixed> $query
     * @param RequestOptions|null $options
     * @return Response<DeliveriesResult>
     */
    public function listDeliveries(#[SensitiveParameter] array $query = [], #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request('GET', self::PATH.'/deliveries', true, $options, DeliveriesResult::fromPayload(...), $query);
    }

    /**
     * Reads a delivery with its recorded HTTP attempts.
     *
     * @param string $deliveryId
     * @param RequestOptions|null $options
     * @return Response<DeliveryResult>
     */
    public function getDelivery(#[SensitiveParameter] string $deliveryId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request('GET', self::deliveryPath($deliveryId), true, $options, DeliveryResult::fromPayload(...));
    }

    /**
     * Schedules an eligible delivery again. The server may return an existing
     * delivery state or reject a delivery tied to a retired protocol.
     *
     * @param string $deliveryId
     * @param RequestOptions|null $options
     * @return Response<DeliveryResult>
     */
    public function retryDelivery(#[SensitiveParameter] string $deliveryId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            self::deliveryPath($deliveryId).'/retry',
            true,
            $options,
            DeliveryResult::fromPayload(...),
        );
    }

    /**
     * Encodes the opaque endpoint identifier as one path segment.
     *
     * @param string $id
     * @return string
     */
    private static function endpointPath(#[SensitiveParameter] string $id): string
    {
        return self::PATH.'/'.PathSegment::encode($id);
    }

    /**
     * Encodes the opaque delivery identifier as one path segment.
     *
     * @param string $id
     * @return string
     */
    private static function deliveryPath(#[SensitiveParameter] string $id): string
    {
        return self::PATH.'/deliveries/'.PathSegment::encode($id);
    }
}
