<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use Generator;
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
 * The History resource provides order searches, status dictionaries and point lookups for
 * imports. The public dictionary is available before sign-in. Order records are always scoped
 * to the authenticated client.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$history
 */
final readonly class History
{
    /**
     * Keeps the status vocabulary and order searches on the same installation. Each traversal
     * owns its own position so independent imports can share the client.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Loads the public order status dictionary without authenticating a client.
     *
     * Use the stable keys to build a filter and the translated names for display. The
     * dictionary contains no private order data and does not grant permission to perform an
     * action on an order.
     *
     * @param Options|null $options
     * @return Response<list<Model\OrderStatusDictionaryItem>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The installation may reject the public dictionary
     *     request.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see History::list()
     */
    public function publicStatuses(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::HistoryPublicStatuses,
            Value::field('statuses', Value::listOf(Model\OrderStatusDictionaryItem::decode(...))),
            options: $options,
        );
    }

    /**
     * Retrieves the status dictionary through the authenticated order history endpoint.
     *
     * Use the published IDs and keys when building order filters. Sort and presentation fields
     * describe the dictionary. To learn what a customer can do with one order, read that
     * order's allowed actions.
     *
     * @param Options|null $options
     * @return Response<list<Model\OrderStatusDictionaryItem>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The token needs status dictionary or order history
     *     access.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Orders::actions()
     */
    public function statuses(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::HistoryStatuses,
            Value::field('statuses', Value::listOf(Model\OrderStatusDictionaryItem::decode(...))),
            options: $options,
        );
    }

    /**
     * Returns a single page of the current client's orders matching the supplied filters.
     *
     * Select status keys or a numeric status ID and preserve decimal amount bounds as text.
     * Use pagination metadata to distinguish an empty page from the end of a larger import.
     * The query never changes order state.
     *
     * @param Page|null $query Order filters, sort and the requested page or cursor position.
     * @param Options|null $options
     * @return Response<list<Model\Order>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException An unsupported filter or sort can invalidate the
     *     order search.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see History::pages()
     */
    public function list(
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::HistoryList,
            Value::listOf(Model\Order::decode(...), $query->perPage ?? Page::MAX_SIZE),
            query: $query?->parameters() ?? [],
            options: $options,
        );
    }

    /**
     * Iterates through a bounded number of order pages without prefetching.
     *
     * Set a positive page budget. Commit each page before recording its continuation. Resume
     * with the same filters, sort and page size. The iterator stops on an inconsistent
     * position and leaves previously processed pages intact. Handle API and transport failures
     * while iterating over list() responses.
     *
     * @param int $maxPages Positive upper bound on requests issued while iterating.
     * @param Page|null $query Initial history position and the filters that define this import.
     * @param Options|null $options Trace and locale settings retained for each page request.
     * @return Generator<int, Response<list<Model\Order>>, void, void>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException A page budget of at least one is required.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException The server supplied an inconsistent
     *     continuation.
     *
     * @see History::list()
     */
    public function pages(
        int $maxPages,
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Generator {
        return Traversal::pages($this->list(...), $maxPages, $query, $options);
    }

    /**
     * Retrieves one order from the authenticated history using an ID, public number or
     * tracking reference.
     *
     * Use this lookup to reconcile an imported row with the latest server record. If the
     * account cannot access the order, no substitute row is returned. Keep customer details
     * out of import logs.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Options|null $options
     * @return Response<Model\Order>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException A private record outside the account's order
     *     history cannot be retrieved.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Orders::find()
     */
    public function get(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::HistoryGet,
            Model\Order::decode(...),
            path: ['order' => $order],
            options: $options,
        );
    }
}
