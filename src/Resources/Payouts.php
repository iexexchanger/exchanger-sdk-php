<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use Generator;
use IEXExchanger\Sdk\Exception\InputException;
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
 * The Payouts resource previews partner withdrawals, submits payout requests and reads their
 * processing state. An accepted request can debit the available balance while confirmation or
 * transfer remains pending.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$payouts
 */
final readonly class Payouts
{
    /**
     * Binds balance checks and withdrawal requests to one partner account. The client leaves
     * the operation key and the saved payout payload under caller control.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Lists the currencies and withdrawal methods available to this partner, together with the
     * base balance.
     *
     * Check the minimum, request eligibility, wallet restrictions, precision and confirmation
     * policy before asking for an amount. A listed method can still become unavailable by the
     * time the customer confirms.
     *
     * @param Options|null $options
     * @return Response<Model\PayoutMethods>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The token must be permitted to read partner
     *     withdrawal options.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Payouts::preview()
     */
    public function methods(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::PayoutsMethods,
            Model\PayoutMethods::decode(...),
            options: $options,
        );
    }

    /**
     * Reads one page of partner payout requests filtered by status, currency, amount or date.
     *
     * Keep the requested amount distinct from the debit in the base currency. Check individual
     * payout states before treating an accepted withdrawal as paid. The result may contain
     * private destination details.
     *
     * @param Page|null $query Payout filters and the desired page, including decimal amount bounds when
     *     needed.
     * @param Options|null $options
     * @return Response<list<Model\PartnerPayout>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Unsupported payout filters can prevent a history
     *     lookup.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Payouts::get()
     */
    public function list(
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::PayoutsList,
            Value::listOf(Model\PartnerPayout::decode(...), $query->perPage ?? Page::MAX_SIZE),
            query: $query?->parameters() ?? [],
            options: $options,
        );
    }

    /**
     * Walks withdrawal history lazily up to a positive page budget.
     *
     * Persist each payout ID and its latest status before checkpointing the page. Breaking
     * iteration prevents further reads. If a response contains an inconsistent position,
     * resume from the last confirmed checkpoint with unchanged filters. Handle API and
     * transport failures while iterating over list() responses.
     *
     * @param int $maxPages Positive upper bound on requests issued while iterating.
     * @param Page|null $query Starting window and payout filters used for every batch.
     * @param Options|null $options Trace and locale settings retained for each page request.
     * @return Generator<int, Response<list<Model\PartnerPayout>>, void, void>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException A page budget of at least one is required.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException The server supplied an inconsistent
     *     continuation.
     *
     * @see Payouts::list()
     */
    public function pages(
        int $maxPages,
        #[SensitiveParameter] ?Page $query = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Generator {
        return Traversal::pages($this->list(...), $maxPages, $query, $options);
    }

    /**
     * Retrieves an owned payout request by ID, including its confirmation policy.
     *
     * Use the status and available processing timestamps to distinguish a pending request from
     * a completed transfer. A lookup failure does not establish that a previous debit failed.
     * Resolve the original request before considering a new one.
     *
     * @param string|int $payout Identifier of the partner payout request being reconciled.
     * @param Options|null $options
     * @return Response<Model\PayoutDetails>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The payout ID must identify a request owned by this
     *     partner.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Payouts::list()
     */
    public function get(
        #[SensitiveParameter] string|int $payout,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        $id = filter_var($payout, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!is_int($id) || (string) $id !== (string) $payout) {
            throw new InputException('Expected a positive payout identifier.');
        }

        return $this->session->request(
            Operation::PayoutsGet,
            Value::matchingId(
                $id,
                Model\PayoutDetails::decode(...),
                static fn (Model\PayoutDetails $result): int => $result->payout->id,
            ),
            path: ['payout' => $payout],
            options: $options,
        );
    }

    /**
     * Creates a pending withdrawal and debits the requested base amount from the available
     * partner balance once.
     *
     * Omitting the amount requests the entire available balance. Persist the body and key
     * before sending. Reusing both returns the existing request even after the response cache
     * expires. Inspect the confirmation requirement because email approval and transfer
     * processing may still be pending.
     *
     * @param Input\Payout|string $input Chosen currency, destination and optional decimal amount, or the
     *     exact saved JSON.
     * @param string $key Unique key retained with this payout until the outcome is reconciled.
     * @param Options|null $options Locale and trace overrides. Pass the operation key directly in $key.
     * @return Response<Model\PayoutResult>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException An insufficient balance, rejected destination or
     *     key conflict can prevent a new withdrawal.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException The account may already have been debited.
     *     Preserve the same key and payload.
     *
     * @see Payouts::get()
     */
    public function request(
        #[SensitiveParameter] Input\Payout|string $input,
        #[SensitiveParameter] string $key,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        $request = Input\Payout::prepare($input, $this->session->maxRequestBodyBytes());

        return $this->session->request(
            Operation::PayoutsRequest,
            Value::matchingId(
                $request['currencyId'],
                Model\PayoutResult::decode(...),
                static fn (Model\PayoutResult $result): ?int => $result->payout->currency?->id,
            ),
            json: $request['json'],
            key: $key,
            options: $options,
        );
    }

    /**
     * Calculates the requested payout, base amount and fees at current conditions.
     *
     * Choose an available currency and wallet. Leaving the amount absent previews the full
     * balance. The result includes precision and confirmation requirements. A preview creates
     * no withdrawal, reserves no funds and does not lock the quoted terms.
     *
     * @param Input\Payout|string $input Proposed withdrawal terms or saved JSON to evaluate without
     *     debiting the balance.
     * @param Options|null $options
     * @return Response<Model\PartnerPayoutPreview>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Current balance or destination restrictions can
     *     prevent a valid preview.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Payouts::request()
     */
    public function preview(
        #[SensitiveParameter] Input\Payout|string $input,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        $request = Input\Payout::prepare($input, $this->session->maxRequestBodyBytes());

        return $this->session->request(
            Operation::PayoutsPreview,
            Value::matchingId(
                $request['currencyId'],
                Value::field('preview', Model\PartnerPayoutPreview::decode(...)),
                static fn (Model\PartnerPayoutPreview $result): int => $result->currency->id,
            ),
            json: $request['json'],
            options: $options,
        );
    }
}
