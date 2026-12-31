<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use Generator;
use IEXExchanger\Sdk\Input;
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
 * The Account resource reads the signed-in client profile and manages order reviews. The
 * profile covers this account's token grants, while review searches contain only published
 * entries.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$account
 */
final readonly class Account
{
    /**
     * Associates reviews and profile reads with the authenticated customer. Review ownership
     * is checked by the installation when a submission arrives.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Reads the current account and the permissions of the token used for this request.
     *
     * Use the profile to check account identity and effective scopes before starting an
     * operation. The result can contain contact details and token metadata. Keep it out of
     * public logs and shared caches.
     *
     * @param Options|null $options
     * @return Response<Model\Client>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The token needs permission to read the current
     *     client profile.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see System::scopes()
     */
    public function profile(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::AccountProfile,
            Model\Client::decode(...),
            options: $options,
        );
    }

    /**
     * Returns one page of published customer reviews matching the order, rating or date
     * filters.
     *
     * Check publication state when comparing the list with a recent submission. A review still
     * awaiting moderation can be absent even if creation succeeded. Request another page only
     * when the metadata indicates more results.
     *
     * @param Page|null $query Review filters and requested position in the published list.
     * @param Options|null $options
     * @return Response<list<Model\Review>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The server can reject invalid review filters.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Account::reviewPages()
     */
    public function reviews(
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::AccountReviews,
            Value::listOf(Model\Review::decode(...), $query->perPage ?? Page::MAX_SIZE),
            query: $query?->parameters() ?? [],
            options: $options,
        );
    }

    /**
     * Iterates over published reviews in bounded batches while preserving the initial search
     * criteria.
     *
     * Use a positive page budget for an import and stop early when the target review is found.
     * Each page is fetched only on demand. An invalid continuation ends the scan without
     * silently skipping reviews. Handle API and transport failures while iterating over
     * reviews() responses.
     *
     * @param int $maxPages Positive upper bound on requests issued while iterating.
     * @param Page|null $query Starting window and fixed rating, order or creation-date filters.
     * @param Options|null $options Trace and locale settings retained for each page request.
     * @return Generator<int, Response<list<Model\Review>>, void, void>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException A page budget of at least one is required.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException The server supplied an inconsistent
     *     continuation.
     *
     * @see Account::reviews()
     */
    public function reviewPages(
        int $maxPages,
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Generator {
        return Traversal::pages($this->reviews(...), $maxPages, $query, $options);
    }

    /**
     * Submits a customer review for one of the current client's orders.
     *
     * Provide the author's name and text with exactly one order or tracking reference.
     * Optional scores range from one to five. Inspect the returned moderation status before
     * displaying the review. A missing public listing alone is no reason to post it twice.
     *
     * @param Input\Review $input Review content, a single owned order reference and optional scores.
     * @param Options|null $options
     * @return Response<Model\Review>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The installation may reject an ineligible order or
     *     an existing review.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Account::reviews()
     */
    public function review(
        #[SensitiveParameter] Input\Review $input,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::AccountReview,
            Value::field('review', Model\Review::decode(...)),
            json: $input->json($this->session->maxRequestBodyBytes()),
            options: $options,
        );
    }
}
