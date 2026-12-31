<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Session;
use IEXExchanger\Sdk\Internal\Value;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Response;
use IEXExchanger\Sdk\Upload;
use SensitiveParameter;

/**
 * The Payments resource separates preparation of payment instructions, provider progress and
 * receipt uploads. The customer declaration belongs to the order, while the provider reports
 * its own confirmation.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$payments
 */
final readonly class Payments
{
    /**
     * Keeps the instruction request, progress checks and receipt uploads tied to one account.
     * The session signs multipart receipt bytes as well as bodyless payment operations.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Reads the current payment instructions for an order without creating a provider invoice.
     *
     * Check the status and mode before using the details. Only a ready order can expose
     * requisites or a checkout URL. Treat both as private, and respect the returned expiry
     * when displaying instructions.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Options|null $options
     * @return Response<Model\ExchangePaymentInstructions>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException An inaccessible order can fail the lookup
     *     independently of payment readiness.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Payments::prepare()
     */
    public function instructions(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::PaymentsInstructions,
            Value::field('payment_instructions', Model\ExchangePaymentInstructions::decode(...)),
            path: ['order' => $order],
            options: $options,
        );
    }

    /**
     * Asks the installation to prepare payment for an order using a bodyless request.
     *
     * The acknowledgement reports preparation state and deliberately omits the destination and
     * checkout URL. Poll the instructions endpoint to obtain them. After an uncertain
     * response, check the current state before requesting preparation again.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Options|null $options
     * @return Response<Model\ExchangePaymentInstructions>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Operator notification can be temporarily
     *     unavailable. Retry the same preparation request in that case.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException A preparation response must not disclose
     *     payment details.
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Payments::instructions()
     */
    public function prepare(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::PaymentsPrepare,
            Value::field('payment_instructions', Model\ExchangePaymentInstructions::prepared(...)),
            path: ['order' => $order],
            options: $options,
        );
    }

    /**
     * Reports whether the provider is checking or has confirmed payment for an order.
     *
     * The response includes up to 50 recorded transitions and a truncation indicator. Absence
     * of a stored confirmation alone cannot prove that funds were never received. Reconcile
     * the provider state before acting on an ambiguous result.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Options|null $options
     * @return Response<Model\ExchangeOrderPaymentStatus>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The integration needs permission to read payment
     *     instructions for this order.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Orders::status()
     */
    public function status(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::PaymentsStatus,
            Model\ExchangeOrderPaymentStatus::decode(...),
            path: ['order' => $order],
            options: $options,
        );
    }

    /**
     * Lists the authenticated client's receipt metadata for an order in ascending ID order.
     *
     * Start without an after-ID and use the returned next_after_id for the following batch. A
     * missing continuation ends the scan. Results contain file identifiers, sizes and media
     * types without downloading the evidence itself.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param int|null $afterId Last receipt ID from the preceding batch, or null for the beginning.
     * @param int|null $limit Maximum number of receipts to read, from 1 through 100 when supplied.
     * @param Options|null $options
     * @return Response<Model\ExchangeOrderReceipts>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The installation can deny access to the order's
     *     receipt files.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Payments::attachReceipt()
     */
    public function receipts(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] ?int $afterId = null,
        #[SensitiveParameter] ?int $limit = null,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::PaymentsReceipts,
            static function (#[SensitiveParameter] mixed $value) use ($afterId, $limit): Model\ExchangeOrderReceipts {
                $page = Model\ExchangeOrderReceipts::decode($value);
                if (count($page->receipts) > ($limit ?? 25)) {
                    throw new ProtocolException('The receipt page exceeds the requested limit.');
                }
                if ($afterId !== null && $page->receipts !== [] && $page->receipts[0]->id <= $afterId) {
                    throw new ProtocolException('The receipt page did not advance past the requested identifier.');
                }

                return $page;
            },
            path: ['order' => $order],
            query: ['after_id' => Guard::optionalId($afterId), 'limit' => Guard::pageSize($limit)],
            options: $options,
        );
    }

    /**
     * Attaches one receipt file to an owned order and returns the stored receipt metadata.
     *
     * Retain the order reference, key and original file bytes together. A replay with the same
     * key and file can recover the receipt after the response cache expires. If the receipt
     * disappears or changes owner, a 404 leaves the key occupied. Uploading evidence never
     * confirms payment.
     *
     * @param string|int $order Database ID, public order number or tracking reference.
     * @param Upload $upload Original receipt file with its filename and media type.
     * @param string $key Stable key reserved for this receipt on this order.
     * @param Options|null $options Locale and trace overrides. Pass the operation key directly in $key.
     * @return Response<Model\ExchangeOrderReceipt>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException A conflicting file or an unavailable original
     *     receipt can prevent recovery with the supplied key.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException Keep the same file and key if the response
     *     was lost.
     *
     * @see Orders::confirm()
     */
    public function attachReceipt(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] Upload $upload,
        #[SensitiveParameter] string $key,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::PaymentsAttachReceipt,
            Value::field('receipt', Model\ExchangeOrderReceipt::decode(...)),
            path: ['order' => $order],
            upload: $upload,
            key: $key,
            options: $options,
        );
    }
}
