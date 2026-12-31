<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use IEXExchanger\Sdk\Internal\Session;
use SensitiveParameter;

/**
 * Single entry point for the resources of one exchange installation.
 *
 * Create one client per origin and credential set. Start with $client->system->check() for
 * public availability or $client->system->authenticate() to test signed access. Follow the
 * resource properties to move from catalog discovery to pricing, order submission and payment
 * tracking.
 *
 * A successful REST call returns a typed Response with its request metadata. Response::raw()
 * exposes the original envelope, which may contain private data. Options override the locale
 * or trace IDs for one call without changing the shared configuration.
 *
 * Input errors are local. An API rejection carries the server error code, while an unreadable
 * response or a transport failure can leave the outcome of a write unknown. The client never
 * retries automatically. Keep the original key and payload when recovering a keyed write.
 *
 * For a public availability check, pass only the installation origin.
 *
 *     $client = new Exchanger(new Configuration('https://exchange.example'));
 *     $status = $client->system->check()->data->status;
 *
 * @see Configuration
 * @see Options
 * @see Response
 */
final readonly class Exchanger
{
    /**
     * Checks availability and authentication independently. Inspect token health and quota
     * before scheduling a large import.
     */
    public Resources\System $system;

    /**
     * Resolves contract versions and schema documents. Use the matching public or signed index
     * to discover available keys.
     */
    public Resources\Registry $registry;

    /**
     * Locates enabled directions for the selected currencies. Read the route capabilities to
     * build the current exchange form.
     */
    public Resources\Catalog $catalog;

    /**
     * Prices drafts, runs preflight and submits orders. Persist the reviewed request and key
     * before committing an exchange.
     */
    public Resources\Exchange $exchange;

    /**
     * Reads a single exchange and applies customer actions. Check the permitted transitions
     * before declaring payment or cancelling.
     */
    public Resources\Orders $orders;

    /**
     * Searches the client’s orders and lists status labels. Use bounded page traversal to
     * import matching records incrementally.
     */
    public Resources\History $history;

    /**
     * Prepares instructions and reports provider progress. Attaching a receipt and confirming
     * payment are separate actions.
     */
    public Resources\Payments $payments;

    /**
     * Discovers identity and card requirements. Submit only the evidence requested for the
     * current account or order.
     */
    public Resources\Verification $verification;

    /**
     * Uploads verification evidence and route attachments. Use intent UUIDs for verification
     * and scoped tokens for form fields.
     */
    public Resources\Files $files;

    /**
     * Reads the customer profile and manages reviews. Inspect the current token grants before
     * offering a signed workflow.
     */
    public Resources\Account $account;

    /**
     * Reports referral activity and commission balances. Match each bonus adjustment to its
     * original exchange when reconciling.
     */
    public Resources\Partners $partners;

    /**
     * Previews fees and submits partner withdrawals. Check confirmation requirements before
     * interpreting a pending request.
     */
    public Resources\Payouts $payouts;

    /**
     * Configures webhook receivers and signing secrets. Save each newly issued secret with its
     * endpoint ID before leaving the setup flow.
     */
    public Resources\Subscriptions $subscriptions;

    /**
     * Tracks events and delivery attempts. Verify inbound signatures locally and deduplicate
     * by event ID.
     */
    public Resources\Notifications $notifications;

    /**
     * Binds all resources to one configured HTTP session without contacting the server.
     *
     * Credentials may be omitted for public discovery. Supply them when building the
     * configuration for private operations. A local webhook verifier uses the destination
     * secret independently of those credentials.
     *
     * @param Configuration $configuration API origin, credentials, locale, transport and request limits.
     *
     * @throws \RuntimeException If the default Guzzle handler cannot use curl_exec.
     *
     * @see Resources\System::authenticate()
     * @see Resources\Notifications::verifier()
     */
    public function __construct(#[SensitiveParameter] Configuration $configuration)
    {
        $session = new Session($configuration);
        $this->system = new Resources\System($session);
        $this->registry = new Resources\Registry($session);
        $this->catalog = new Resources\Catalog($session);
        $this->exchange = new Resources\Exchange($session);
        $this->orders = new Resources\Orders($session);
        $this->history = new Resources\History($session);
        $this->payments = new Resources\Payments($session);
        $this->verification = new Resources\Verification($session);
        $this->files = new Resources\Files($session);
        $this->account = new Resources\Account($session);
        $this->partners = new Resources\Partners($session);
        $this->payouts = new Resources\Payouts($session);
        $this->subscriptions = new Resources\Subscriptions($session);
        $this->notifications = new Resources\Notifications($session);
    }
}
