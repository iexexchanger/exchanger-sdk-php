<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Internal\Json;
use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Session;
use IEXExchanger\Sdk\Internal\Value;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Response;
use SensitiveParameter;

/**
 * The Orders resource tracks individual exchanges and issues customer actions. An order can be
 * located by database ID, public number or tracking reference. Permission to act depends on
 * its current state.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$orders
 */
final readonly class Orders
{
    /**
     * Connects order lookups and transitions to the same authenticated account. Action
     * availability is evaluated by the server for each order and can change between calls.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Retrieves the authenticated client's order by ID, public number or tracking reference.
     *
     * Use the order's exact amounts and state to render its details. The record may include
     * payment data and customer contact information. Prefer the compact summary when polling
     * needs only the current state.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Options|null $options
     * @return Response<Model\Order>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The reference must identify an order accessible to
     *     the current client.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Orders::summary()
     */
    public function find(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::OrdersFind,
            Model\Order::decode(...),
            path: ['order' => $order],
            options: $options,
        );
    }

    /**
     * Requests cancellation of the identified exchange using the HTTP DELETE operation.
     *
     * The result describes the order after the cancellation request. Its history remains
     * relevant. Check the current actions before attempting a transition. If the response is
     * lost, read the order before sending another cancellation.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Options|null $options
     * @return Response<Model\Order>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The server can reject cancellation after the order
     *     advances.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Orders::actions()
     */
    public function cancelByDelete(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::OrdersCancelByDelete,
            Value::field('order', Model\Order::decode(...)),
            path: ['order' => $order],
            options: $options,
        );
    }

    /**
     * Reads the order and its current status together for a supplied order reference.
     *
     * Use the returned status key and finality flag to decide whether to continue polling. A
     * customer declaration and a provider confirmation are distinct signals. Read payment
     * progress when a settlement decision matters.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Options|null $options
     * @return Response<Model\OrderStatus>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The order must remain visible to the current token.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Payments::status()
     */
    public function status(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::OrdersStatus,
            Model\OrderStatus::decode(...),
            path: ['order' => $order],
            options: $options,
        );
    }

    /**
     * Inspects the current transitions and requirements for an order without applying them.
     *
     * Use the allowed actions to enable confirmation or cancellation controls. The order can
     * advance between this read and a write. Refresh the action list if the server rejects a
     * transition that was previously available.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Options|null $options
     * @return Response<Model\OrderActions>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The server can deny access to the requested order's
     *     transition rules.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Orders::confirm()
     */
    public function actions(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::OrdersActions,
            Value::field('actions', Model\OrderActions::decode(...)),
            path: ['order' => $order],
            options: $options,
        );
    }

    /**
     * Records the customer's paid or unpaid declaration for the identified order.
     *
     * Choose exactly "paid" or "unpaid" and inspect the returned order state. A customer
     * declaration does not establish provider settlement. After an uncertain response, read
     * the order and payment progress before declaring again.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param string $type Customer declaration, either "paid" or "unpaid".
     * @param Options|null $options
     * @return Response<Model\Order>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The current order state can disallow the selected
     *     declaration.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Payments::status()
     */
    public function confirm(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] string $type,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::OrdersConfirm,
            Value::field('order', Model\Order::decode(...)),
            path: ['order' => $order],
            json: Json::encode(['type' => Guard::choice($type, ['paid', 'unpaid'])]),
            options: $options,
        );
    }

    /**
     * Requests cancellation through the order's POST action and returns the resulting order.
     *
     * Cancellation is subject to the current state. If another actor advanced the order or the
     * request timed out, inspect the latest state and permitted actions before trying again.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Options|null $options
     * @return Response<Model\Order>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException A state change can make the cancellation action
     *     unavailable.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Orders::actions()
     */
    public function cancel(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::OrdersCancel,
            Value::field('order', Model\Order::decode(...)),
            path: ['order' => $order],
            options: $options,
        );
    }

    /**
     * Reads the order references, current status and last update time for lightweight polling.
     *
     * Use the stable status key for decisions and the localized name for display. Stop polling
     * when the status is final. Fetch the full record separately when amounts or customer
     * information are needed.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Options|null $options
     * @return Response<Model\ExchangeOrderStatusSummary>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Loss of access to the order must stop polling.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Orders::find()
     */
    public function summary(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::OrdersSummary,
            Model\ExchangeOrderStatusSummary::decode(...),
            path: ['order' => $order],
            options: $options,
        );
    }
}
