<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Session;
use IEXExchanger\Sdk\Internal\Value;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Response;
use SensitiveParameter;

/**
 * The System resource checks installation availability, authentication and account health.
 * Start with the public ping, then use the signed ping to distinguish a connectivity problem
 * from a credential failure.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$system
 */
final readonly class System
{
    /**
     * Keeps the unauthenticated and signed checks on the same origin so a successful probe
     * identifies the installation that will receive subsequent requests.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Reads the site's display name, status and clock without sending credentials.
     *
     * Use this probe before configuring a token. A successful response confirms public API
     * reachability only. The server clock can help diagnose rejected signed requests when the
     * local clock differs.
     *
     * @param Options|null $options
     * @return Response<Model\Availability>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The installation can reject a public probe during
     *     maintenance.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see System::authenticate()
     */
    public function check(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SystemCheck,
            Model\Availability::decode(...),
            options: $options,
        );
    }

    /**
     * Checks the configured token and HMAC secret against the private ping endpoint.
     *
     * The reply carries the installation's name, status and time. A successful signature check
     * says nothing about permission to create orders. Inspect the token on the account profile
     * before enabling writes.
     *
     * @param Options|null $options
     * @return Response<Model\Availability>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException An invalid token, mismatched signing secret or
     *     excessive clock skew can cause authentication to fail.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Account::profile()
     */
    public function authenticate(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SystemAuthenticate,
            Model\Availability::decode(...),
            options: $options,
        );
    }

    /**
     * Reads the current client's integration health, including token, security and quota
     * diagnostics.
     *
     * Use the returned component states to distinguish a webhook problem from an exhausted
     * quota or disabled token. The health status can report a problem even when the HTTP
     * request succeeds.
     *
     * @param Options|null $options
     * @return Response<Model\ClientApiHealth>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Client health diagnostics require access to the
     *     account's health or profile scope.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see System::usage()
     */
    public function health(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SystemHealth,
            Value::field('health', Model\ClientApiHealth::decode(...)),
            options: $options,
        );
    }

    /**
     * Loads the installation's scope catalog with risk labels and affected endpoints.
     *
     * Use these descriptions when choosing permissions for a new token. A grantable scope in
     * the catalog may still be absent from the current token. Read the profile for the actual
     * grants.
     *
     * @param Options|null $options
     * @return Response<list<Model\ApiScope>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Reading the scope catalog requires permission to
     *     inspect scopes.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Account::profile()
     */
    public function scopes(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SystemScopes,
            Value::field('scopes', Value::listOf(Model\ApiScope::decode(...))),
            options: $options,
        );
    }

    /**
     * Reports token usage, quota windows and any billing estimate available to this client.
     *
     * The daily and monthly limits can be absent. Keep that distinction when calculating
     * remaining capacity, and present the estimated amount with its reported currency. The
     * report does not reserve future requests.
     *
     * @param Options|null $options
     * @return Response<Model\UsageSummary>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The server may withhold metering data from tokens
     *     without usage access.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see System::health()
     */
    public function usage(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::SystemUsage,
            Model\UsageSummary::decode(...),
            options: $options,
        );
    }
}
