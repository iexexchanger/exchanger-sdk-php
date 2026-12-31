<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Session;
use IEXExchanger\Sdk\Internal\Value;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Response;
use SensitiveParameter;

/**
 * The Exchange resource prices and checks order drafts before creating an exchange. Carry
 * exact decimal inputs and the corresponding signed snapshot from one stage to the next. Only
 * submission creates an order.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$exchange
 */
final readonly class Exchange
{
    /**
     * Uses one account and origin for quote, preflight and submission. The caller owns the
     * draft, its snapshot and the durable key used to recover an uncertain write.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Calculates the give and receive amounts for one route and a positive decimal amount.
     *
     * Keep the rate, amounts and snapshot from the same result. A quote creates no order and
     * reserves no funds. When the route, price options or amount change, obtain a new quote
     * before preflight to avoid using a stale snapshot.
     *
     * @param Input\Quote|string $input Route selection, decimal give amount and pricing choices, or the
     *     saved JSON object.
     * @param Options|null $options
     * @return Response<Model\Pricing>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The route can reject an amount outside its limits
     *     or an unavailable fee choice.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException The price or its route snapshot is incomplete.
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Exchange::preflight()
     */
    public function quote(
        #[SensitiveParameter] Input\Quote|string $input,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        $request = Input\Quote::prepare($input, $this->session->maxRequestBodyBytes());

        return $this->session->request(
            Operation::ExchangeQuote,
            Value::matchingId(
                $request['routeId'],
                Model\Pricing::decode(...),
                static fn (Model\Pricing $result): int => $result->quote->route->id,
            ),
            json: $request['json'],
            options: $options,
        );
    }

    /**
     * Runs the sandbox order workflow with the supplied draft and returns the simulation and
     * preflight result.
     *
     * This operation creates no exchange order. Inspect the simulation and event identifiers
     * separately from the eligibility flags. For a selected city with handover enabled, supply
     * the required office or courier details. A token without sandbox access can be rejected
     * even when it can quote the same route.
     *
     * @param Input\NewOrder|string $input Sandbox order draft with route-specific fields and snapshot, or
     *     its saved JSON.
     * @param Options|null $options
     * @return Response<Model\Simulation>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Invalid handover selections can produce HTTP 422
     *     before a simulation is returned.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Exchange::preflight()
     */
    public function simulate(
        #[SensitiveParameter] Input\NewOrder|string $input,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        $request = Input\NewOrder::prepare($input, $this->session->maxRequestBodyBytes());

        return $this->session->request(
            Operation::ExchangeSimulate,
            Value::matchingId(
                $request['routeId'],
                Value::field('simulation', Model\Simulation::decode(...)),
                static fn (Model\Simulation $result): int => $result->preflight->quote->route->id,
            ),
            json: $request['json'],
            options: $options,
        );
    }

    /**
     * Checks a proposed exchange against the current route, account and submitted field
     * values.
     *
     * A successful response can still identify missing fields. External checks are deferred
     * until creation. Inspect both eligibility flags and validation issues. Keep the reviewed
     * inputs with the returned snapshot and repeat the check after edits. No order is created.
     *
     * @param Input\NewOrder|string $input Draft containing the quote inputs, snapshot and customer
     *     answers, or its saved JSON.
     * @param Options|null $options
     * @return Response<Model\ExchangeOrderPreflight>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException An invalid or expired snapshot can require a new
     *     quote.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException A malformed eligibility result must never be
     *     used as approval.
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Exchange::submit()
     */
    public function preflight(
        #[SensitiveParameter] Input\NewOrder|string $input,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        $request = Input\NewOrder::prepare($input, $this->session->maxRequestBodyBytes());

        return $this->session->request(
            Operation::ExchangePreflight,
            Value::matchingId(
                $request['routeId'],
                Value::field('preflight', Model\ExchangeOrderPreflight::decode(...)),
                static fn (Model\ExchangeOrderPreflight $result): int => $result->quote->route->id,
            ),
            json: $request['json'],
            options: $options,
        );
    }

    /**
     * Creates an exchange order from the reviewed draft and returns the resulting order
     * record.
     *
     * Persist the exact JSON and a new operation key before the first attempt. A timeout can
     * occur after creation. Reconcile against order history or resubmit the same bytes and
     * key. Changing the key can create another order.
     *
     * @param Input\NewOrder|string $input Approved order inputs or the original JSON string saved before
     *     the first attempt.
     * @param string $key Durable key assigned to this specific order and its original body.
     * @param Options|null $options Locale and trace overrides. Pass the operation key directly in $key.
     * @return Response<Model\Order>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Creation can still fail external checks or conflict
     *     with an earlier use of the key.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException The order may exist. Reconcile the original
     *     key and saved JSON.
     *
     * @see Orders::find()
     */
    public function submit(
        #[SensitiveParameter] Input\NewOrder|string $input,
        #[SensitiveParameter] string $key,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        $request = Input\NewOrder::prepare($input, $this->session->maxRequestBodyBytes());

        return $this->session->request(
            Operation::ExchangeSubmit,
            Value::matchingId(
                $request['routeId'],
                Value::field('order', Model\Order::decode(...)),
                static fn (Model\Order $result): ?int => $result->direction?->id,
            ),
            json: $request['json'],
            key: $key,
            options: $options,
        );
    }
}
