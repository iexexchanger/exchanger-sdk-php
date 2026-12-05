<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Response;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\PathSegment;
use IEXExchanger\Sdk\Internal\Http\Payload;
use IEXExchanger\Sdk\Api\Upload;
use SensitiveParameter;

/**
 * Handles identity, card, and order verification and the upload intents they consume.
 */
final readonly class VerificationClient
{
    /**
     * Receives the request executor shared by the SDK client.
     *
     * @internal
     *
     * @param Executor $executor
     */
    public function __construct(private Executor $executor)
    {
    }

    /**
     * Reads verification requirements for an order, a route, or a payment-system pair.
     *
     * @param VerificationQuery|null $query
     * @param RequestOptions|null $options
     * @return Response<VerificationRequirements>
     */
    public function requirements(#[SensitiveParameter] ?VerificationQuery $query = null, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/verifications/requirements',
            true,
            $options,
            Payload::fieldDecoder('requirements', VerificationRequirements::fromPayload(...)),
            query: $query?->toQuery() ?? [],
        );
    }

    /**
     * Reads the current identity status, published form, or provider handoff.
     *
     * @param RequestOptions|null $options
     * @return Response<IdentityRequirements>
     */
    public function identityRequirements(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/verifications/identity',
            true,
            $options,
            Payload::fieldDecoder('requirements', IdentityRequirements::fromPayload(...)),
        );
    }

    /**
     * Submits the current identity form using the keyed field values and committed file intents.
     *
     * @param IdentityVerificationCreateRequest $input
     * @param RequestOptions|null $options
     * @return Response<IdentityVerification>
     */
    public function createIdentity(
        #[SensitiveParameter] IdentityVerificationCreateRequest $input,
        #[SensitiveParameter] ?RequestOptions $options = null,
    ): Response {
        return $this->executor->request(
            'POST',
            '/private/verifications/identity',
            true,
            $options,
            Payload::fieldDecoder('verification', IdentityVerification::fromPayload(...)),
            body: $input->toPayload($this->executor->maxRequestBodyBytes()),
        );
    }

    /**
     * Reads an owned identity verification and its review status.
     *
     * @param string|int $verification The verification UUID or legacy numeric identifier.
     * @param RequestOptions|null $options
     * @return Response<IdentityVerification>
     */
    public function identity(#[SensitiveParameter] string|int $verification, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/verifications/identity/'.PathSegment::encode($verification),
            true,
            $options,
            Payload::fieldDecoder('verification', IdentityVerification::fromPayload(...)),
        );
    }

    /**
     * Reports whether the caller should wait for identity review or may resubmit.
     *
     * @param string|int $verification The verification UUID or legacy numeric identifier.
     * @param RequestOptions|null $options
     * @return Response<VerificationActions>
     */
    public function identityActions(#[SensitiveParameter] string|int $verification, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/verifications/identity/'.PathSegment::encode($verification).'/actions',
            true,
            $options,
            Payload::fieldDecoder('actions', VerificationActions::fromPayload(...)),
        );
    }

    /**
     * Submits a card verification with the committed primary and optional additional image intents.
     *
     * @param CardVerificationCreateRequest $input
     * @param RequestOptions|null $options
     * @return Response<CardVerification>
     */
    public function createCard(
        #[SensitiveParameter] CardVerificationCreateRequest $input,
        #[SensitiveParameter] ?RequestOptions $options = null,
    ): Response {
        return $this->executor->request(
            'POST',
            '/private/verifications/cards',
            true,
            $options,
            Payload::fieldDecoder('verification', CardVerification::fromPayload(...)),
            body: $input->toPayload(),
        );
    }

    /**
     * Reads an owned card verification and its public status and files.
     *
     * @param string|int $verification The verification UUID or legacy numeric identifier.
     * @param RequestOptions|null $options
     * @return Response<CardVerification>
     */
    public function card(#[SensitiveParameter] string|int $verification, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/verifications/cards/'.PathSegment::encode($verification),
            true,
            $options,
            Payload::fieldDecoder('verification', CardVerification::fromPayload(...)),
        );
    }

    /**
     * Reports whether the caller should wait for a card review or may resubmit.
     *
     * @param string|int $verification The verification UUID or legacy numeric identifier.
     * @param RequestOptions|null $options
     * @return Response<VerificationActions>
     */
    public function cardActions(#[SensitiveParameter] string|int $verification, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/verifications/cards/'.PathSegment::encode($verification).'/actions',
            true,
            $options,
            Payload::fieldDecoder('actions', VerificationActions::fromPayload(...)),
        );
    }

    /**
     * Reads identity and card requirements for a specific existing order.
     *
     * @param string|int $order The public order reference accepted by the installation.
     * @param RequestOptions|null $options
     * @return Response<VerificationRequirements>
     */
    public function forOrder(#[SensitiveParameter] string|int $order, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/exchange/orders/'.PathSegment::encode($order).'/verifications',
            true,
            $options,
            Payload::fieldDecoder('requirements', VerificationRequirements::fromPayload(...)),
        );
    }

    /**
     * Submits verification steps for an existing exchange order and returns the new requirements.
     *
     * @param string|int $order The public order reference accepted by the installation.
     * @param OrderVerificationSubmitRequest $input
     * @param RequestOptions|null $options
     * @return Response<OrderVerificationSubmission>
     */
    public function submitForOrder(
        #[SensitiveParameter] string|int $order,
        #[SensitiveParameter] OrderVerificationSubmitRequest $input,
        #[SensitiveParameter] ?RequestOptions $options = null,
    ): Response {
        return $this->executor->request(
            'POST',
            '/private/exchange/orders/'.PathSegment::encode($order).'/verifications/submit',
            true,
            $options,
            OrderVerificationSubmission::fromPayload(...),
            body: $input->toPayload($this->executor->maxRequestBodyBytes()),
        );
    }

    /**
     * Creates a scoped upload intent with the installation's accepted file constraints.
     *
     * @param UploadIntentCreateRequest $input
     * @param RequestOptions|null $options
     * @return Response<UploadIntent>
     */
    public function createUploadIntent(#[SensitiveParameter] UploadIntentCreateRequest $input, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            '/private/files/upload-intents',
            true,
            $options,
            Payload::fieldDecoder('upload_intent', UploadIntent::fromPayload(...)),
            body: $input->toPayload(),
        );
    }

    /**
     * Reads an owned upload intent and its current lifecycle state.
     *
     * @param string $intent The upload intent UUID.
     * @param RequestOptions|null $options
     * @return Response<UploadIntent>
     */
    public function uploadIntent(#[SensitiveParameter] string $intent, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/files/upload-intents/'.PathSegment::encode($intent),
            true,
            $options,
            Payload::fieldDecoder('upload_intent', UploadIntent::fromPayload(...)),
        );
    }

    /**
     * Commits the file bytes to an existing intent so the document can be referenced from a verification.
     *
     * @param string $intent The upload intent UUID.
     * @param Upload $file
     * @param RequestOptions|null $options
     * @return Response<UploadIntent>
     */
    public function commitUploadIntent(
        #[SensitiveParameter] string $intent,
        #[SensitiveParameter] Upload $file,
        #[SensitiveParameter] ?RequestOptions $options = null,
    ): Response {
        return $this->executor->request(
            'POST',
            '/private/files/upload-intents/'.PathSegment::encode($intent).'/commit',
            true,
            $options,
            Payload::fieldDecoder('upload_intent', UploadIntent::fromPayload(...)),
            upload: $file,
        );
    }
}
