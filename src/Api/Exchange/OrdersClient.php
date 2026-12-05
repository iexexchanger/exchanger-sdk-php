<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Response;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Api\Upload;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\PathSegment;
use InvalidArgumentException;
use SensitiveParameter;

/**
 * Exposes exchange orders, state transitions and payment instructions.
 */
final readonly class OrdersClient
{
    /**
     * Binds the service to the HTTP executor shared by the SDK client.
     *
     * @internal
     *
     * @param Executor $executor
     */
    public function __construct(private Executor $executor)
    {
    }

    /**
     * Reads the public order-state dictionary without credentials.
     *
     * @param RequestOptions|null $options
     * @return Response<list<OrderStatusDictionaryItem>>
     */
    public function publicStatuses(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/public/orders/statuses',
            false,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): array => ExchangePayload::mapList(
                ExchangePayload::object($payload, $metadata)->statuses ?? null,
                $metadata,
                OrderStatusDictionaryItem::fromPayload(...),
            ),
        );
    }

    /**
     * Reads the authenticated order-state dictionary for the current integration.
     *
     * @param RequestOptions|null $options
     * @return Response<list<OrderStatusDictionaryItem>>
     */
    public function privateStatuses(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/orders/statuses',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): array => ExchangePayload::mapList(
                ExchangePayload::object($payload, $metadata)->statuses ?? null,
                $metadata,
                OrderStatusDictionaryItem::fromPayload(...),
            ),
        );
    }

    /**
     * Lists orders available to the credential owner.
     *
     * @param array<string, mixed> $query Pagination, sort and filter values documented for this resource.
     * @param RequestOptions|null $options
     * @return Response<list<Order>>
     */
    public function list(#[SensitiveParameter] array $query = [], #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/orders',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): array => ExchangePayload::mapList(
                $payload,
                $metadata,
                Order::fromPayload(...),
            ),
            query: $query,
        );
    }

    /**
     * Reads an order through the account orders collection.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param RequestOptions|null $options
     * @return Response<Order>
     */
    public function getAccountOrder(#[SensitiveParameter] string|int $order, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/orders/'.self::orderSegment($order),
            true,
            $options,
            Order::fromPayload(...),
        );
    }

    /**
     * Checks the exchange inputs and returns the route requirements before creation.
     *
     * This operation can return a valid response with canCreateOrder set to false.
     *
     * @param CreateOrderRequest $input
     * @param RequestOptions|null $options
     * @return Response<Preflight>
     */
    public function preflight(#[SensitiveParameter] CreateOrderRequest $input, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            '/private/exchange/orders/preflight',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): Preflight => Preflight::fromPayload(
                ExchangePayload::object($payload, $metadata)->preflight ?? null,
                $metadata,
            ),
            body: $input->toPayload($this->executor->maxRequestBodyBytes()),
        );
    }

    /**
     * Creates an order or returns the result of a previous request with the same key.
     *
     * Reuse the key and the exact same request bytes after an ambiguous network failure.
     *
     * @param CreateOrderRequest|string $input An order request or its original serialized JSON object.
     * @param string $idempotencyKey A stable operation key persisted before the first request.
     * @param RequestOptions|null $options
     * @return Response<Order>
     */
    public function create(
        #[SensitiveParameter] CreateOrderRequest|string $input,
        #[SensitiveParameter] string $idempotencyKey,
        #[SensitiveParameter] ?RequestOptions $options = null,
    ): Response {
        $options = ($options ?? new RequestOptions())->withIdempotencyKey($idempotencyKey);
        $body = $input instanceof CreateOrderRequest ? $input->toPayload($this->executor->maxRequestBodyBytes()) : $input;

        return $this->executor->request(
            'POST',
            '/private/exchange/orders',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): Order => Order::fromPayload(
                ExchangePayload::object($payload, $metadata)->order ?? null,
                $metadata,
            ),
            body: $body,
        );
    }

    /**
     * Reads the full order from the exchange orders endpoint.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param RequestOptions|null $options
     * @return Response<Order>
     */
    public function get(#[SensitiveParameter] string|int $order, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            self::orderPath($order),
            true,
            $options,
            Order::fromPayload(...),
        );
    }

    /**
     * Cancels an order through the documented DELETE endpoint.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param RequestOptions|null $options
     * @return Response<Order>
     */
    public function cancelByDelete(#[SensitiveParameter] string|int $order, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'DELETE',
            self::orderPath($order),
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): Order => Order::fromPayload(
                ExchangePayload::object($payload, $metadata)->order ?? null,
                $metadata,
            ),
        );
    }

    /**
     * Reads the order and its current state together.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param RequestOptions|null $options
     * @return Response<OrderStatus>
     */
    public function status(#[SensitiveParameter] string|int $order, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            self::orderPath($order).'/status',
            true,
            $options,
            OrderStatus::fromPayload(...),
        );
    }

    /**
     * Reads the actions allowed for the order and the current token.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param RequestOptions|null $options
     * @return Response<OrderActions>
     */
    public function actions(#[SensitiveParameter] string|int $order, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            self::orderPath($order).'/actions',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): OrderActions => OrderActions::fromPayload(
                ExchangePayload::object($payload, $metadata)->actions ?? null,
                $metadata,
            ),
        );
    }

    /**
     * Reports whether the customer has submitted payment.
     *
     * The report does not establish that the payment provider confirmed the transfer.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param string $type Either paid or unpaid.
     * @param string|null $incomeCode Deprecated receipt code.
     * @param RequestOptions|null $options
     * @return Response<Order>
     */
    public function confirm(#[SensitiveParameter] string|int $order, string $type, #[SensitiveParameter] ?string $incomeCode = null, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        if (!in_array($type, ['paid', 'unpaid'], true)) {
            throw new InvalidArgumentException('The payment confirmation must be paid or unpaid.');
        }

        $body = ['type' => $type];
        if ($incomeCode !== null) {
            $body['income_code'] = $incomeCode;
        }

        return $this->executor->request(
            'POST',
            self::orderPath($order).'/confirm',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): Order => Order::fromPayload(
                ExchangePayload::object($payload, $metadata)->order ?? null,
                $metadata,
            ),
            body: $body,
        );
    }

    /**
     * Requests cancellation through the order cancellation action.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param RequestOptions|null $options
     * @return Response<Order>
     */
    public function cancel(#[SensitiveParameter] string|int $order, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            self::orderPath($order).'/cancel',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): Order => Order::fromPayload(
                ExchangePayload::object($payload, $metadata)->order ?? null,
                $metadata,
            ),
        );
    }

    /**
     * Reads the current payment instructions without initiating preparation.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param RequestOptions|null $options
     * @return Response<PaymentInstructions>
     */
    public function paymentInstructions(#[SensitiveParameter] string|int $order, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            self::orderPath($order).'/payment-instructions',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): PaymentInstructions => PaymentInstructions::fromPayload(
                ExchangePayload::object($payload, $metadata)->payment_instructions ?? null,
                $metadata,
            ),
        );
    }

    /**
     * Starts payment preparation and returns its current state.
     *
     * The request body is empty. Read paymentInstructions to obtain the latest details.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param RequestOptions|null $options
     * @return Response<PaymentInstructions>
     */
    public function preparePaymentInstructions(#[SensitiveParameter] string|int $order, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            self::orderPath($order).'/payment-instructions',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): PaymentInstructions => PaymentInstructions::fromPreparationPayload(
                ExchangePayload::object($payload, $metadata)->payment_instructions ?? null,
                $metadata,
            ),
        );
    }

    /**
     * Reads the compact identifiers and state for order polling.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param RequestOptions|null $options
     * @return Response<OrderStatusSummary>
     */
    public function statusSummary(#[SensitiveParameter] string|int $order, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            self::orderPath($order).'/status-summary',
            true,
            $options,
            OrderStatusSummary::fromPayload(...),
        );
    }

    /**
     * Reads provider confirmation and the payment timeline for an order.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param RequestOptions|null $options
     * @return Response<PaymentStatus>
     */
    public function paymentStatus(#[SensitiveParameter] string|int $order, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            self::orderPath($order).'/payment-status',
            true,
            $options,
            PaymentStatus::fromPayload(...),
        );
    }

    /**
     * Lists receipt metadata and its ID-based continuation.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param int|null $afterId The nextAfterId value from the previous response.
     * @param int|null $limit The requested page size.
     * @param RequestOptions|null $options
     * @return Response<ReceiptPage>
     */
    public function receipts(#[SensitiveParameter] string|int $order, ?int $afterId = null, ?int $limit = null, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            self::orderPath($order).'/receipts',
            true,
            $options,
            ReceiptPage::fromPayload(...),
            query: array_filter(
                ['after_id' => $afterId, 'limit' => $limit],
                static fn (?int $value): bool => $value !== null,
            ),
        );
    }

    /**
     * Attaches one receipt to the order or recovers a previous attachment result.
     *
     * Reuse the key, file bytes, file name and media type for a retry.
     *
     * @param string|int $order Public ID, tracking ID or numeric order identifier.
     * @param Upload $file The exact file name, contents and media type to send.
     * @param string $idempotencyKey A stable operation key persisted before the first request.
     * @param RequestOptions|null $options
     * @return Response<Receipt>
     */
    public function attachReceipt(#[SensitiveParameter] string|int $order, #[SensitiveParameter] Upload $file, #[SensitiveParameter] string $idempotencyKey, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        $options = ($options ?? new RequestOptions())->withIdempotencyKey($idempotencyKey);

        return $this->executor->request(
            'POST',
            self::orderPath($order).'/receipts',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): Receipt => Receipt::fromPayload(
                ExchangePayload::object($payload, $metadata)->receipt ?? null,
                $metadata,
            ),
            upload: $file,
        );
    }

    /**
     * Escapes an opaque order identifier as one non-empty URI segment.
     *
     * @param string|int $order
     * @return string
     */
    private static function orderSegment(#[SensitiveParameter] string|int $order): string
    {
        $identifier = (string) $order;
        if ($identifier === '' || $identifier === '.' || $identifier === '..') {
            throw new InvalidArgumentException('The order identifier must be a non-empty path segment.');
        }

        return PathSegment::encode($identifier);
    }

    /**
     * Builds the common exchange order path for the specified order.
     *
     * @param string|int $order
     * @return string
     */
    private static function orderPath(#[SensitiveParameter] string|int $order): string
    {
        return '/private/exchange/orders/'.self::orderSegment($order);
    }
}
