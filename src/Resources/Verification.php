<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Session;
use IEXExchanger\Sdk\Internal\Value;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Response;
use SensitiveParameter;

/**
 * The Verification resource discovers identity and card checks and submits the evidence
 * requested by the installation. Check which actions are allowed before resubmitting a
 * rejected verification.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$verification
 */
final readonly class Verification
{
    /**
     * Binds forms and verification records to the same account as its uploaded evidence. The
     * session never stores form answers between requests.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Reads the identity and card checks currently applicable to a specific order.
     *
     * Inspect the current verification states, submission permissions and payment restrictions
     * separately. A required check may already be under review. Refresh this view before
     * requesting additional evidence from the customer.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Options|null $options
     * @return Response<Model\VerificationRequirements>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The token needs permission to inspect checks for
     *     the specified order.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Verification::submit()
     */
    public function forOrder(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::VerificationForOrder,
            Value::field('requirements', Model\VerificationRequirements::decode(...)),
            path: ['order' => $order],
            options: $options,
        );
    }

    /**
     * Sends the selected identity check, card check or both in the context of one order.
     *
     * Reference committed uploads in the appropriate fields. The result identifies submitted
     * records and the remaining requirements. Submission may leave a check pending. If the
     * response is lost, inspect the order requirements before reusing one-time uploads.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Input\Verification $input Identity answers, card evidence or both, limited to the checks
     *     being submitted.
     * @param Options|null $options
     * @return Response<Model\VerificationResult>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Missing evidence or a consumed intent can prevent
     *     creation of a requested check.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Verification::forOrder()
     */
    public function submit(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] Input\Verification $input,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::VerificationSubmit,
            Model\VerificationResult::decode(...),
            path: ['order' => $order],
            json: $input->json($this->session->maxRequestBodyBytes()),
            options: $options,
        );
    }

    /**
     * Looks up verification policy by order, route or payment system selection.
     *
     * Choose exactly one context. Order lookups require verification-read permission.
     * When selecting by payment system, supply both sides without an order or route ID.
     * Use identityForm() for the account's own policy outside checkout.
     *
     * @param string|int|null $order Existing order reference when checking an already submitted exchange.
     * @param int|null $routeId Selected exchange route for a draft.
     * @param int|null $incomePaymentSystem Giving side of the payment system selection.
     * @param int|null $outcomePaymentSystem Receiving side of the payment system selection.
     * @param Options|null $options
     * @return Response<Model\VerificationRequirements>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Looking up a particular order requires
     *     verification-read access.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Verification::forOrder()
     */
    public function requirements(
        #[SensitiveParameter] string|int|null $order = null,
        #[SensitiveParameter] ?int $routeId = null,
        #[SensitiveParameter] ?int $incomePaymentSystem = null,
        #[SensitiveParameter] ?int $outcomePaymentSystem = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        $hasPaymentSystem = $incomePaymentSystem !== null || $outcomePaymentSystem !== null;
        if (($order !== null && $routeId !== null) || ($hasPaymentSystem && ($order !== null || $routeId !== null))) {
            throw new InputException('Use exactly one verification selector.');
        }

        if (is_int($order)) {
            Guard::positive($order);
        } elseif ($order !== null) {
            Guard::text($order, maximum: 128);
            if (trim($order) === '0') {
                throw new InputException('A nonzero order reference is required.');
            }
        } elseif ($routeId === null && ($incomePaymentSystem === null || $outcomePaymentSystem === null)) {
            throw new InputException('Provide an order, a route or both payment systems.');
        }

        return $this->session->request(
            Operation::VerificationRequirements,
            Value::field('requirements', Model\VerificationRequirements::decode(...)),
            query: [
                'order' => $order,
                'route_id' => Guard::optionalId($routeId),
                'income_payment_system' => Guard::optionalId($incomePaymentSystem),
                'outcome_payment_system' => Guard::optionalId($outcomePaymentSystem),
            ],
            options: $options,
        );
    }

    /**
     * Loads the current identity status and the installation's identity collection mode.
     *
     * In manual mode, build the form from the published keys, constraints and upload limits.
     * In provider mode, use the authenticated handoff URL privately. An unavailable mode
     * cannot accept a manual submission.
     *
     * @param Options|null $options
     * @return Response<Model\IdentityVerificationRequirements>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Identity form discovery requires the current
     *     account's verification-read permission.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Verification::submitIdentity()
     */
    public function identityForm(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::VerificationIdentityForm,
            Value::field('requirements', Model\IdentityVerificationRequirements::decode(...)),
            options: $options,
        );
    }

    /**
     * Creates a manual identity verification from field answers and committed upload
     * references.
     *
     * Group document IDs by the exact published field keys. Save the returned verification
     * reference for status checks. A new record can await review, so check its actions before
     * submitting replacement evidence.
     *
     * @param Input\Identity $input Answers and lists of committed intent UUIDs grouped by form field.
     * @param Options|null $options
     * @return Response<Model\IdentityVerification>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The installation can reject fields or files that no
     *     longer match its published form.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Verification::identityActions()
     */
    public function submitIdentity(
        #[SensitiveParameter] Input\Identity $input,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::VerificationSubmitIdentity,
            Value::field('verification', Model\IdentityVerification::decode(...)),
            json: $input->json($this->session->maxRequestBodyBytes()),
            options: $options,
        );
    }

    /**
     * Retrieves the status and review details of an identity verification owned by the client.
     *
     * Keep the exact public reference from the submission response. Review comments can
     * contain personal information. Use the action endpoint to determine whether a
     * rejection permits another submission.
     *
     * @param string $verification Opaque public reference from the submission's uuid field.
     * @param Options|null $options
     * @return Response<Model\IdentityVerification>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The supplied reference must belong to an accessible
     *     identity submission.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Verification::identityActions()
     */
    public function identity(
        #[SensitiveParameter] string $verification,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::VerificationIdentity,
            Value::field('verification', static function (#[SensitiveParameter] mixed $value) use ($verification): Model\IdentityVerification {
                $record = Model\IdentityVerification::decode($value);
                if ($record->uuid !== $verification) {
                    throw new ProtocolException('The response belongs to another identity submission.');
                }

                return $record;
            }),
            path: ['verification' => self::identityReference($verification)],
            options: $options,
        );
    }

    /**
     * Checks whether an identity verification should await review or may be resubmitted.
     *
     * The result pairs the current status with the allowed actions. Use it to decide whether
     * to collect replacement documents. Reading the actions does not restart the review or
     * consume file references.
     *
     * @param string $verification Public reference of the identity check whose actions are requested.
     * @param Options|null $options
     * @return Response<Model\VerificationActionState>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Action discovery can fail if the identity record is
     *     no longer accessible.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Verification::identity()
     */
    public function identityActions(
        #[SensitiveParameter] string $verification,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::VerificationIdentityActions,
            Value::field('actions', static function (#[SensitiveParameter] mixed $value) use ($verification): Model\VerificationActionState {
                $actions = Model\VerificationActionState::decode($value);
                if ($actions->status->verificationUuid !== $verification) {
                    throw new ProtocolException('The actions belong to another identity submission.');
                }

                return $actions;
            }),
            path: ['verification' => self::identityReference($verification)],
            options: $options,
        );
    }

    /**
     * Keeps both identity reads in the public reference namespace. A numeric
     * record ID can select a different submission on the server.
     *
     * @param string $reference Value returned in the manual submission's uuid field.
     * @return string Unmodified reference for the signed path.
     *
     * @throws InputException If the supplied reference is blank or numeric.
     */
    private static function identityReference(#[SensitiveParameter] string $reference): string
    {
        if (!Value::isIdentityReference($reference)) {
            throw new InputException('Use the public reference returned with the identity submission.');
        }

        return $reference;
    }

    /**
     * Creates a card or account verification using the primary committed photo and any allowed
     * additional photos.
     *
     * Supply a number and at least one order or currency reference. The result includes a
     * masked value and review state. If submission times out, check the order's current
     * requirements before uploading the same evidence again.
     *
     * @param Input\Card $input Card details, primary intent UUID and any secondary photo references
     *     allowed by the installation.
     * @param Options|null $options
     * @return Response<Model\CardVerification>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The server can reject an invalid photo reference or
     *     unsupported additional evidence.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Verification::cardActions()
     */
    public function submitCard(
        #[SensitiveParameter] Input\Card $input,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        // A nested card inherits the order from its request path. The
        // standalone endpoint must receive its context in the document.
        $fields = $input->fields();
        if (!isset($fields['order']) && !isset($fields['currency_id'])) {
            throw new InputException('Supply an order or currency for standalone card verification.');
        }

        return $this->session->request(
            Operation::VerificationSubmitCard,
            Value::field('verification', Model\CardVerification::decode(...)),
            json: $input->json($this->session->maxRequestBodyBytes()),
            options: $options,
        );
    }

    /**
     * Reads the authenticated client's card verification by the reference returned when it was
     * created.
     *
     * Inspect the masked account value, current status and any reviewer message. Protect the
     * returned photo and preview references. The lookup does not start another review.
     *
     * @param string|int $verification Identifier of the card or account check to retrieve.
     * @param Options|null $options
     * @return Response<Model\CardVerification>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The check must belong to the authenticated client.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Verification::cardActions()
     */
    public function card(
        #[SensitiveParameter] string|int $verification,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::VerificationCard,
            Value::field('verification', Model\CardVerification::decode(...)),
            path: ['verification' => $verification],
            options: $options,
        );
    }

    /**
     * Reports the review and resubmission actions available for a card verification.
     *
     * Use these permissions when offering replacement photos after a rejection. A record
     * waiting for review may disallow another submission. Recheck the actions if the state
     * changes before the customer responds.
     *
     * @param string|int $verification Card verification reference associated with the current evidence.
     * @param Options|null $options
     * @return Response<Model\VerificationActionState>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The client must be allowed to inspect the
     *     referenced card check.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Verification::card()
     */
    public function cardActions(
        #[SensitiveParameter] string|int $verification,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::VerificationCardActions,
            Value::field('actions', Model\VerificationActionState::decode(...)),
            path: ['verification' => $verification],
            options: $options,
        );
    }
}
