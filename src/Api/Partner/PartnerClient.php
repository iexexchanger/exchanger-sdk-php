<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Response;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\PathSegment;
use IEXExchanger\Sdk\Internal\Http\Payload;
use SensitiveParameter;

/**
 * Provides referral reporting and idempotent partner payout operations.
 */
final readonly class PartnerClient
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
     * Reads the partner profile, referral link, program, balance, and aggregate statistics.
     *
     * @param RequestOptions|null $options
     * @return Response<PartnerProfile>
     */
    public function profile(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get('/private/partner', true, $options, PartnerProfile::fromPayload(...));
    }

    /**
     * Reads balance and referral program statistics for the partner.
     *
     * @param RequestOptions|null $options
     * @return Response<PartnerStatistics>
     */
    public function statistics(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/partner/statistics',
            true,
            $options,
            PartnerStatistics::fromPayload(...),
        );
    }

    /**
     * Reads a page of referrals and their order activity.
     *
     * @param array<string, mixed> $query
     * @param RequestOptions|null $options
     * @return Response<list<PartnerReferral>>
     */
    public function referrals(#[SensitiveParameter] array $query = [], #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/partner/referrals',
            true,
            $options,
            Payload::listDecoder(PartnerReferral::fromPayload(...)),
            query: $query,
        );
    }

    /**
     * Reads a page of exchange accruals and reversals.
     *
     * @param array<string, mixed> $query
     * @param RequestOptions|null $options
     * @return Response<list<PartnerExchange>>
     */
    public function exchanges(#[SensitiveParameter] array $query = [], #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/partner/exchanges',
            true,
            $options,
            Payload::listDecoder(PartnerExchange::fromPayload(...)),
            query: $query,
        );
    }

    /**
     * Lists payout methods, available balance, decimal precision, and the confirmation policy.
     *
     * @param RequestOptions|null $options
     * @return Response<PayoutMethods>
     */
    public function payoutMethods(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/partner/payout-methods',
            true,
            $options,
            PayoutMethods::fromPayload(...),
        );
    }

    /**
     * Reads a page of partner payouts and their exact stored amounts.
     *
     * @param array<string, mixed> $query
     * @param RequestOptions|null $options
     * @return Response<list<PartnerPayout>>
     */
    public function payouts(#[SensitiveParameter] array $query = [], #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/partner/payouts',
            true,
            $options,
            Payload::listDecoder(PartnerPayout::fromPayload(...)),
            query: $query,
        );
    }

    /**
     * Reads one owned payout and reports whether it still requires confirmation.
     *
     * @param int $payoutId
     * @param RequestOptions|null $options
     * @return Response<PayoutReceipt>
     */
    public function payout(#[SensitiveParameter] int $payoutId, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/partner/payouts/'.PathSegment::encode($payoutId),
            true,
            $options,
            PayoutReceipt::fromPayload(...),
        );
    }

    /**
     * Calculates a payout without reserving the balance or creating a request.
     *
     * @param PartnerPayoutCreateRequest $input
     * @param RequestOptions|null $options
     * @return Response<PayoutPreview>
     */
    public function previewPayout(#[SensitiveParameter] PartnerPayoutCreateRequest $input, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            '/private/partner/payouts/preview',
            true,
            $options,
            Payload::fieldDecoder('preview', PayoutPreview::fromPayload(...)),
            body: $input->toPayload(),
        );
    }

    /**
     * Creates a payout using a caller-owned idempotency key.
     * Persist the key and the same input before sending, and reuse both after an ambiguous transport failure.
     *
     * @param PartnerPayoutCreateRequest $input
     * @param string $idempotencyKey The stable key for this payout operation.
     * @param RequestOptions|null $options
     * @return Response<PayoutReceipt>
     */
    public function createPayout(
        #[SensitiveParameter] PartnerPayoutCreateRequest $input,
        #[SensitiveParameter] string $idempotencyKey,
        #[SensitiveParameter] ?RequestOptions $options = null,
    ): Response {
        return $this->executor->request(
            'POST',
            '/private/partner/payouts',
            true,
            ($options ?? new RequestOptions())->withIdempotencyKey($idempotencyKey),
            PayoutReceipt::fromPayload(...),
            body: $input->toPayload(),
        );
    }
}
