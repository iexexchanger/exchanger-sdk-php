<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use GuzzleHttp\Psr7\HttpFactory;
use IEXExchanger\Sdk\Api\Account\AccountClient;
use IEXExchanger\Sdk\Api\Exchange\ExchangeClient;
use IEXExchanger\Sdk\Api\Exchange\OrdersClient;
use IEXExchanger\Sdk\Api\Partner\PartnerClient;
use IEXExchanger\Sdk\Api\Platform\PlatformClient;
use IEXExchanger\Sdk\Api\Verification\VerificationClient;
use IEXExchanger\Sdk\Api\Webhooks\WebhooksClient;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\BoundedGuzzleTransport;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use SensitiveParameter;

/**
 * Creates API services for one iEXExchanger installation.
 * Multiple clients can use different credentials within the same process.
 */
final readonly class Client
{
    private PlatformClient $platform;

    private ExchangeClient $exchange;

    private OrdersClient $orders;

    private VerificationClient $verification;

    private AccountClient $account;

    private PartnerClient $partner;

    private WebhooksClient $webhooks;

    /**
     * Wires API services to a bounded Guzzle transport by default.
     *
     * An injected transport must send the request as supplied and return redirects as responses.
     * Configure timeouts and disable request retries, debug logging, and body transformations
     * on the transport. These settings preserve the signed bytes and keep credentials private.
     *
     * @param Config $config
     * @param ClientInterface|null $transport
     * @param RequestFactoryInterface|null $requestFactory
     * @param StreamFactoryInterface|null $streamFactory Optional factory for JSON bodies. Uploads use a bounded temporary stream.
     */
    public function __construct(
        #[SensitiveParameter] Config $config,
        ?ClientInterface $transport = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        $transport ??= new BoundedGuzzleTransport($config);
        $requestFactory ??= new HttpFactory();

        $executor = new Executor($config, $transport, $requestFactory, $streamFactory);
        $this->platform = new PlatformClient($executor);
        $this->exchange = new ExchangeClient($executor);
        $this->orders = new OrdersClient($executor);
        $this->verification = new VerificationClient($executor);
        $this->account = new AccountClient($executor);
        $this->partner = new PartnerClient($executor);
        $this->webhooks = new WebhooksClient($executor);
    }

    /**
     * Returns the availability service for the configured installation.
     *
     * @return PlatformClient
     */
    public function platform(): PlatformClient
    {
        return $this->platform;
    }

    /**
     * Returns the service for catalog, quote, and simulation operations.
     *
     * @return ExchangeClient
     */
    public function exchange(): ExchangeClient
    {
        return $this->exchange;
    }

    /**
     * Returns the service for orders, payments, and receipts.
     *
     * @return OrdersClient
     */
    public function orders(): OrdersClient
    {
        return $this->orders;
    }

    /**
     * Returns the service for verification and upload intents.
     *
     * @return VerificationClient
     */
    public function verification(): VerificationClient
    {
        return $this->verification;
    }

    /**
     * Returns the service for the authenticated profile and reviews.
     *
     * @return AccountClient
     */
    public function account(): AccountClient
    {
        return $this->account;
    }

    /**
     * Returns the service for partner statistics, referrals, and payouts.
     *
     * @return PartnerClient
     */
    public function partner(): PartnerClient
    {
        return $this->partner;
    }

    /**
     * Returns the service for webhook subscriptions, events, and deliveries.
     *
     * @return WebhooksClient
     */
    public function webhooks(): WebhooksClient
    {
        return $this->webhooks;
    }
}
