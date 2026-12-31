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
 * The Partners resource connects referral activity, exchange bonuses and the partner balance.
 * Compare ledger totals and reversals with the detailed rows before reconciling earnings or
 * requesting a withdrawal.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$partners
 */
final readonly class Partners
{
    /**
     * Keeps partner reports scoped to the account whose integration credentials are active.
     * Each report uses its own permission and query filters.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Reads the partner's program terms, referral link, balance and activity summary.
     *
     * Use the referral code supplied by the installation and handle an absent program or link.
     * The current percentages describe this account's terms. Historical bonus amounts belong
     * to their individual exchange records.
     *
     * @param Options|null $options
     * @return Response<Model\PartnerAccount>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The authenticated account needs access to its
     *     partner profile.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Partners::exchanges()
     */
    public function profile(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::PartnersProfile,
            Model\PartnerAccount::decode(...),
            options: $options,
        );
    }

    /**
     * Returns the partner balance with referral, exchange, payout and ledger aggregates.
     *
     * Keep available and held funds separate. Use the per-currency breakdown for monetary
     * comparisons, especially when an aggregate has no single currency. These figures can
     * change before a payout request is submitted.
     *
     * @param Options|null $options
     * @return Response<Model\PartnerTotals>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Partner reporting requires a statistics grant
     *     separate from ordinary profile access.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Payouts::methods()
     */
    public function statistics(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::PartnersStatistics,
            Model\PartnerTotals::decode(...),
            options: $options,
        );
    }

    /**
     * Lists a page of referred customers and their order activity.
     *
     * Filter by the referral or client details when reconciling a known registration. A row
     * may remain after client information is unavailable. Use the referral ID to track that
     * row and keep contact details private.
     *
     * @param Page|null $query Client, referral and creation-date filters with the desired page position.
     * @param Options|null $options
     * @return Response<list<Model\PartnerReferral>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The server may deny access to the requested
     *     referral list.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Partners::referralPages()
     */
    public function referrals(
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::PartnersReferrals,
            Value::listOf(Model\PartnerReferral::decode(...), $query->perPage ?? Page::MAX_SIZE),
            query: $query?->parameters() ?? [],
            options: $options,
        );
    }

    /**
     * Reads successive pages of matching referrals with a caller-defined request budget.
     *
     * Store the referral rows before advancing the import checkpoint. A positive page limit
     * bounds each run. On a failed page, restart from the last committed position and preserve
     * the original customer filters. Handle API and transport failures while iterating over
     * referrals() responses.
     *
     * @param int $maxPages Positive upper bound on requests issued while iterating.
     * @param Page|null $query Initial referral page and customer selection to retain for the import.
     * @param Options|null $options Trace and locale settings retained for each page request.
     * @return Generator<int, Response<list<Model\PartnerReferral>>, void, void>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException A page budget of at least one is required.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException The server supplied an inconsistent
     *     continuation.
     *
     * @see Partners::referrals()
     */
    public function referralPages(
        int $maxPages,
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Generator {
        return Traversal::pages($this->referrals(...), $maxPages, $query, $options);
    }

    /**
     * Reads one page of exchange bonuses and reversals credited to the current partner.
     *
     * Filter by client, order, status or bonus range. Use the reversal reference to reconcile
     * an adjustment with its original entry and retain the currency of each amount when
     * aggregating results.
     *
     * @param Page|null $query Bonus amounts as decimal bounds, order or client filters and page selection.
     * @param Options|null $options
     * @return Response<list<Model\PartnerExchange>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Invalid bonus ranges can prevent the report from
     *     being generated.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Partners::exchangePages()
     */
    public function exchanges(
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::PartnersExchanges,
            Value::listOf(Model\PartnerExchange::decode(...), $query->perPage ?? Page::MAX_SIZE),
            query: $query?->parameters() ?? [],
            options: $options,
        );
    }

    /**
     * Traverses partner exchange entries while retaining the selected bonus and order filters.
     *
     * Assign a positive page budget and reconcile by entry ID, since one exchange can be
     * associated with a reversal. Stop on a failed page and keep the last committed
     * continuation for a later run. Handle API and transport failures while iterating over
     * exchanges() responses.
     *
     * @param int $maxPages Positive upper bound on requests issued while iterating.
     * @param Page|null $query Initial position and the fixed criteria for this bonus report.
     * @param Options|null $options Trace and locale settings retained for each page request.
     * @return Generator<int, Response<list<Model\PartnerExchange>>, void, void>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException A page budget of at least one is required.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException The server supplied an inconsistent
     *     continuation.
     *
     * @see Partners::exchanges()
     */
    public function exchangePages(
        int $maxPages,
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Generator {
        return Traversal::pages($this->exchanges(...), $maxPages, $query, $options);
    }
}
