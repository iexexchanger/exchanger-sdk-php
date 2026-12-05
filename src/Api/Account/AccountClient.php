<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Response;
use SensitiveParameter;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Provides account profile and review operations for the authenticated client.
 */
final readonly class AccountClient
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
     * Reads the credentials owner and the account data permitted by the current scopes.
     *
     * @param RequestOptions|null $options
     * @return Response<ClientProfile>
     */
    public function profile(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get('/private/client', true, $options, ClientProfile::fromPayload(...));
    }

    /**
     * Reads one page of published reviews using the requested filters and pagination.
     *
     * @param array<string, mixed> $query
     * @param RequestOptions|null $options
     * @return Response<list<Review>>
     */
    public function reviews(#[SensitiveParameter] array $query = [], #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'GET',
            '/private/reviews',
            true,
            $options,
            Payload::listDecoder(Review::fromPayload(...)),
            query: $query,
        );
    }

    /**
     * Submits a review for an eligible order owned by the authenticated client.
     *
     * @param ReviewCreateRequest $input
     * @param RequestOptions|null $options
     * @return Response<Review>
     */
    public function createReview(#[SensitiveParameter] ReviewCreateRequest $input, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->request(
            'POST',
            '/private/reviews',
            true,
            $options,
            Payload::fieldDecoder('review', Review::fromPayload(...)),
            body: $input->toPayload(),
        );
    }
}
