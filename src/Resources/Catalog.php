<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use Generator;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Session;
use IEXExchanger\Sdk\Internal\Traversal;
use IEXExchanger\Sdk\Internal\Value;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Page;
use IEXExchanger\Sdk\Response;
use SensitiveParameter;

/**
 * The Catalog resource connects payment systems to concrete exchange routes. Use route details
 * for operation terms and capabilities for the fields, uploads and actions available to the
 * customer.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$catalog
 */
final readonly class Catalog
{
    /**
     * Uses the client's installation and locale for both catalog discovery and route-specific
     * form definitions. No catalog page or snapshot is cached by this resource.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Reads one page of active payment systems for the selected side, currency or network.
     *
     * A system describes one side of an exchange. Use its identifiers and supported
     * connections to narrow route discovery. Pagination metadata describes this page even when
     * no systems match.
     *
     * @param Page|null $query Payment system filters, sort order and initial page or cursor.
     * @param Options|null $options
     * @return Response<list<Model\PaymentSystem>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The installation can reject unsupported side or
     *     currency filters.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Catalog::routes()
     */
    public function paymentSystems(
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::CatalogPaymentSystems,
            Value::listOf(Model\PaymentSystem::decode(...), $query->perPage ?? Page::MAX_SIZE),
            query: $query?->parameters() ?? [],
            options: $options,
        );
    }

    /**
     * Walks matching payment systems on demand, yielding one response per catalog page.
     *
     * Set a positive page budget and keep the currency and network filters stable when
     * resuming. Breaking the loop prevents another request. A malformed continuation ends the
     * traversal with an error. Handle API and transport failures while iterating over
     * paymentSystems() responses.
     *
     * @param int $maxPages Positive upper bound on requests issued while iterating.
     * @param Page|null $query Starting position and system filters to carry across the catalog.
     * @param Options|null $options Trace and locale settings retained for each page request.
     * @return Generator<int, Response<list<Model\PaymentSystem>>, void, void>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException A page budget of at least one is required.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException The server supplied an inconsistent
     *     continuation.
     *
     * @see Catalog::paymentSystems()
     */
    public function paymentSystemPages(
        int $maxPages,
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Generator {
        return Traversal::pages($this->paymentSystems(...), $maxPages, $query, $options);
    }

    /**
     * Lists one page of exchange directions matching the selected source and destination.
     *
     * Inspect each route's enabled flag and use its ID for pricing. Display names may be
     * absent. An empty result means the current filters yielded no routes on this page.
     *
     * @param Page|null $query Route identifiers, currency filters, sort order and page selection.
     * @param Options|null $options
     * @return Response<list<Model\ExchangeRoute>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The server can reject an invalid route filter or
     *     sort.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Catalog::route()
     */
    public function routes(
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::CatalogRoutes,
            Value::listOf(Model\ExchangeRoute::decode(...), $query->perPage ?? Page::MAX_SIZE),
            query: $query?->parameters() ?? [],
            options: $options,
        );
    }

    /**
     * Streams successive pages of exchange directions for a fixed selection.
     *
     * Only advancing the iterator requests another page, up to the positive page budget. Stop
     * when a matching enabled direction is found. Invalid or repeated positions fail the
     * traversal before more rows are exposed. Handle API and transport failures while
     * iterating over routes() responses.
     *
     * @param int $maxPages Positive upper bound on requests issued while iterating.
     * @param Page|null $query Initial route window and currency pair filters.
     * @param Options|null $options Trace and locale settings retained for each page request.
     * @return Generator<int, Response<list<Model\ExchangeRoute>>, void, void>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException A page budget of at least one is required.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException The server supplied an inconsistent
     *     continuation.
     *
     * @see Catalog::routes()
     */
    public function routePages(
        int $maxPages,
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Generator {
        return Traversal::pages($this->routes(...), $maxPages, $query, $options);
    }

    /**
     * Reads the catalog entry for one active route ID.
     *
     * Use the returned currencies, limits and rate information for the route picker. If the
     * installation no longer exposes this ID, refresh the route list before requesting a
     * price.
     *
     * @param int $route Positive identifier of the selected direction.
     * @param Options|null $options
     * @return Response<Model\ExchangeRoute>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException A disabled direction may disappear from the active
     *     catalog.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Catalog::routes()
     */
    public function route(
        #[SensitiveParameter] int $route,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::CatalogRoute,
            Value::matchingId(
                $route,
                Model\ExchangeRoute::decode(...),
                static fn (Model\ExchangeRoute $result): int => $result->id,
            ),
            path: ['route' => Guard::positive($route)],
            options: $options,
        );
    }

    /**
     * Looks up operation details using a route ID or a complete source and destination pair.
     *
     * Use a selector when the customer supplied currency codes or identifiers instead of a
     * route number. Read the resolved route ID from the response before requesting its
     * capabilities. An incomplete pair cannot identify a direction.
     *
     * @param Input\Route $selector One route ID or the two sides of a currency pair in give and receive
     *     order.
     * @param Options|null $options
     * @return Response<Model\ExchangeRouteDetail>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The selected currencies must resolve to an
     *     available direction.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Catalog::capabilities()
     */
    public function resolve(
        #[SensitiveParameter] Input\Route $selector,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::CatalogResolve,
            Value::matchingId(
                Guard::routeId($selector->parameters()),
                Model\ExchangeRouteDetail::decode(...),
                static fn (Model\ExchangeRouteDetail $result): int => $result->route->id,
            ),
            query: $selector->parameters(),
            options: $options,
        );
    }

    /**
     * Retrieves the operation contract and route details for a known direction ID.
     *
     * Use the published pricing choices and form definitions when constructing a draft.
     * Preserve any returned snapshot with the direction it describes. Refresh stale terms
     * before asking the customer to confirm them.
     *
     * @param int $route Positive identifier of the selected direction.
     * @param Options|null $options
     * @return Response<Model\ExchangeRouteDetail>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The requested route must still expose an active
     *     operation contract.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Exchange::quote()
     */
    public function details(
        #[SensitiveParameter] int $route,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::CatalogDetails,
            Value::matchingId(
                $route,
                Model\ExchangeRouteDetail::decode(...),
                static fn (Model\ExchangeRouteDetail $result): int => $result->route->id,
            ),
            path: ['route' => Guard::positive($route)],
            options: $options,
        );
    }

    /**
     * Reads the available actions, field definitions and upload rules for a route ID.
     *
     * Evaluate conditional requirements using answers from the same field group. Fields can
     * share keys across groups. Refresh the matrix when the form revision changes and run
     * preflight again before submission.
     *
     * @param int $route Positive identifier of the selected direction.
     * @param Options|null $options
     * @return Response<Model\RouteCapabilities>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The token must be able to read route capabilities
     *     or the route catalog.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Exchange::preflight()
     */
    public function capabilities(
        #[SensitiveParameter] int $route,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::CatalogCapabilities,
            Value::matchingId(
                $route,
                Value::field('capabilities', Model\RouteCapabilities::decode(...)),
                static fn (Model\RouteCapabilities $result): int => $result->routeId,
            ),
            path: ['route' => Guard::positive($route)],
            options: $options,
        );
    }

    /**
     * Reads route details by the numeric IDs of the give and receive currencies.
     *
     * The order of the identifiers determines the direction. Use the route and contract
     * returned for this pair rather than applying the reverse direction's rates or limits. A
     * missing pair requires a new catalog selection.
     *
     * @param int $from ID of the currency the customer gives.
     * @param int $to ID of the currency the customer receives.
     * @param Options|null $options
     * @return Response<Model\ExchangeRouteDetail>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The selected currency IDs must form an active pair
     *     in the requested direction.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Catalog::resolve()
     */
    public function pairDetails(
        #[SensitiveParameter] int $from,
        #[SensitiveParameter] int $to,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::CatalogPairDetails,
            Model\ExchangeRouteDetail::decode(...),
            path: ['from' => Guard::positive($from), 'to' => Guard::positive($to)],
            options: $options,
        );
    }

    /**
     * Resolves the operation matrix for an ordered pair of currency IDs.
     *
     * Use the returned route ID and field groups together when preparing a form. Check file
     * restrictions and available actions again if the customer changes either side.
     * Unsupported pairs can fail even when both currencies are listed.
     *
     * @param int $from ID of the currency the customer gives.
     * @param int $to ID of the currency the customer receives.
     * @param Options|null $options
     * @return Response<Model\RouteCapabilities>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The server can reject a pair for which it has no
     *     applicable operation matrix.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Catalog::pairDetails()
     */
    public function pairCapabilities(
        #[SensitiveParameter] int $from,
        #[SensitiveParameter] int $to,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::CatalogPairCapabilities,
            Value::field('capabilities', Model\RouteCapabilities::decode(...)),
            path: ['from' => Guard::positive($from), 'to' => Guard::positive($to)],
            options: $options,
        );
    }
}
