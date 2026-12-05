<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Response;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Api\Upload;
use IEXExchanger\Sdk\Internal\Http\Executor;
use InvalidArgumentException;
use SensitiveParameter;

/**
 * Exposes the exchange catalog, quotes, route uploads and sandbox simulation.
 */
final readonly class ExchangeClient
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
     * Lists payment systems published by the exchanger.
     *
     * @param array<string, mixed> $query Pagination, sort and filter values documented for this resource.
     * @param RequestOptions|null $options
     * @return Response<list<PaymentSystem>>
     */
    public function paymentSystems(#[SensitiveParameter] array $query = [], #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/exchange/payment-systems',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): array => ExchangePayload::mapList(
                $payload,
                $metadata,
                PaymentSystem::fromPayload(...),
            ),
            query: $query,
        );
    }

    /**
     * Lists directions matching the supplied pagination and filters.
     *
     * @param array<string, mixed> $query Pagination, sort and filter values documented for this resource.
     * @param RequestOptions|null $options
     * @return Response<list<ExchangeRoute>>
     */
    public function routes(#[SensitiveParameter] array $query = [], #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/exchange/routes',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): array => ExchangePayload::mapList(
                $payload,
                $metadata,
                ExchangeRoute::fromPayload(...),
            ),
            query: $query,
        );
    }

    /**
     * Reads a direction by its numeric route ID.
     *
     * @param int $routeId
     * @param RequestOptions|null $options
     * @return Response<ExchangeRoute>
     */
    public function route(int $routeId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/exchange/routes/'.$routeId,
            true,
            $options,
            ExchangeRoute::fromPayload(...),
        );
    }

    /**
     * Resolves a route from its ID or a currency pair and returns the operation contract.
     *
     * @param array{route_id?: int, direction_id?: int, from_currency_id?: int, to_currency_id?: int, from?: string, to?: string} $selector
     * @param RequestOptions|null $options
     * @return Response<RouteDetail>
     */
    public function routeDetailsBySelector(#[SensitiveParameter] array $selector, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/exchange/routes/details',
            true,
            $options,
            RouteDetail::fromPayload(...),
            query: $selector,
        );
    }

    /**
     * Reads details for an exchange route, including its published snapshot.
     *
     * @param int $routeId
     * @param RequestOptions|null $options
     * @return Response<RouteDetail>
     */
    public function routeDetails(int $routeId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/exchange/routes/'.$routeId.'/details',
            true,
            $options,
            RouteDetail::fromPayload(...),
        );
    }

    /**
     * Reads the operations and requirements advertised for a route.
     *
     * @param int $routeId
     * @param RequestOptions|null $options
     * @return Response<RouteCapabilities>
     */
    public function routeCapabilities(int $routeId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/exchange/routes/'.$routeId.'/capabilities',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): RouteCapabilities => RouteCapabilities::fromPayload(
                ExchangePayload::object($payload, $metadata)->capabilities ?? null,
                $metadata,
            ),
        );
    }

    /**
     * Reads exchange details for an ordered pair of currency IDs.
     *
     * @param int $fromCurrencyId
     * @param int $toCurrencyId
     * @param RequestOptions|null $options
     * @return Response<RouteDetail>
     */
    public function routeDetailsByCurrencyIds(int $fromCurrencyId, int $toCurrencyId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/exchange/routes/'.$fromCurrencyId.'/'.$toCurrencyId.'/details',
            true,
            $options,
            RouteDetail::fromPayload(...),
        );
    }

    /**
     * Reads capabilities for an ordered pair of currency IDs.
     *
     * @param int $fromCurrencyId
     * @param int $toCurrencyId
     * @param RequestOptions|null $options
     * @return Response<RouteCapabilities>
     */
    public function routeCapabilitiesByCurrencyIds(int $fromCurrencyId, int $toCurrencyId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/exchange/routes/'.$fromCurrencyId.'/'.$toCurrencyId.'/capabilities',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): RouteCapabilities => RouteCapabilities::fromPayload(
                ExchangePayload::object($payload, $metadata)->capabilities ?? null,
                $metadata,
            ),
        );
    }

    /**
     * Calculates an exchange quote and returns the associated signed route snapshot.
     *
     * @param QuoteRequest $input
     * @param RequestOptions|null $options
     * @return Response<QuoteResult>
     */
    public function quote(#[SensitiveParameter] QuoteRequest $input, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            '/private/exchange/quotes',
            true,
            $options,
            QuoteResult::fromPayload(...),
            body: $input->toPayload($this->executor->maxRequestBodyBytes()),
        );
    }

    /**
     * Runs the sandbox simulation and returns the preflight decision and event ID.
     *
     * @param CreateOrderRequest $input
     * @param RequestOptions|null $options
     * @return Response<Simulation>
     */
    public function simulate(#[SensitiveParameter] CreateOrderRequest $input, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            '/private/sandbox/exchange/orders/simulate',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): Simulation => Simulation::fromPayload(
                ExchangePayload::object($payload, $metadata)->simulation ?? null,
                $metadata,
            ),
            body: $input->toPayload($this->executor->maxRequestBodyBytes()),
        );
    }

    /**
     * Uploads one file and returns the token for the route field.
     *
     * The returned token is scoped to the field and can be consumed by an order.
     *
     * @param int $routeId
     * @param string $group One of in, out, direction or user.
     * @param int $fieldId
     * @param Upload $file The exact file name, contents and media type to send.
     * @param RequestOptions|null $options
     * @return Response<FieldUpload>
     */
    public function uploadRouteFieldFile(int $routeId, string $group, int $fieldId, #[SensitiveParameter] Upload $file, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        if (!in_array($group, ['in', 'out', 'direction', 'user'], true)) {
            throw new InvalidArgumentException('The field group is not supported by the exchange API.');
        }

        return $this->executor->request(
            'POST',
            '/private/exchange/routes/'.$routeId.'/fields/'.$group.'/'.$fieldId.'/files',
            true,
            $options,
            static fn (mixed $payload, ResponseMetadata $metadata): FieldUpload => FieldUpload::fromPayload(
                ExchangePayload::object($payload, $metadata)->file ?? null,
                $metadata,
            ),
            upload: $file,
        );
    }
}
