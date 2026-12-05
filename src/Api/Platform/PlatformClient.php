<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Platform;

use IEXExchanger\Sdk\Api\Exception\ApiException;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Exception\TransportException;
use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Api\Response;
use SensitiveParameter;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Executor;
use IEXExchanger\Sdk\Internal\Http\PathSegment;
use IEXExchanger\Sdk\Internal\Http\Payload;
use LogicException;
use stdClass;

/**
 * Exposes health checks, API diagnostics, and schema registries for one installation.
 */
final readonly class PlatformClient
{
    /**
     * Receives the request executor shared by the SDK client.
     *
     * @internal Construct this service through Client::platform().
     *
     * @param Executor $executor
     */
    public function __construct(private Executor $executor)
    {
    }

    /**
     * Calls the public ping endpoint without sending authentication headers.
     *
     * @param RequestOptions|null $options
     * @return Response<PingResult>
     *
     * @throws ApiException If the API rejects the request.
     * @throws ProtocolException If the response does not match the ping contract.
     * @throws TransportException If the HTTP exchange fails.
     */
    public function ping(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get('/ping', false, $options, PingResult::fromPayload(...));
    }

    /**
     * Checks that the configured Bearer token and a fresh HMAC signature authorize a private request.
     *
     * @param RequestOptions|null $options
     * @return Response<PingResult>
     *
     * @throws LogicException If credentials were omitted from the client configuration.
     * @throws ApiException If the API rejects the request.
     * @throws ProtocolException If the response does not match the ping contract.
     * @throws TransportException If the HTTP exchange fails.
     */
    public function privatePing(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get('/private/ping', true, $options, PingResult::fromPayload(...));
    }

    /**
     * Lists the public API contract versions with their related schemas.
     *
     * @param RequestOptions|null $options
     * @return Response<list<ContractVersion>>
     */
    public function publicContracts(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/public/contracts',
            false,
            $options,
            Payload::listDecoder(ContractVersion::fromPayload(...), 'contracts'),
        );
    }

    /**
     * Reads one public API contract by its registry key.
     *
     * @param string $contract
     * @param RequestOptions|null $options
     * @return Response<ContractVersion>
     */
    public function publicContract(#[SensitiveParameter] string $contract, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/public/contracts/'.PathSegment::encode($contract),
            false,
            $options,
            Payload::fieldDecoder('contract', ContractVersion::fromPayload(...)),
        );
    }

    /**
     * Lists the JSON Schemas available through the public registry.
     *
     * @param RequestOptions|null $options
     * @return Response<list<SchemaRegistryItem>>
     */
    public function publicSchemas(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/public/schemas',
            false,
            $options,
            Payload::listDecoder(SchemaRegistryItem::fromPayload(...), 'schemas'),
        );
    }

    /**
     * Reads a JSON Schema document from the public registry.
     *
     * @param string $schema
     * @param RequestOptions|null $options
     * @return Response<stdClass>
     */
    public function publicSchema(#[SensitiveParameter] string $schema, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/public/schemas/'.PathSegment::encode($schema),
            false,
            $options,
            static fn (mixed $value, ResponseMetadata $metadata): stdClass =>
            Payload::read($value, $metadata)->object('schema'),
        );
    }

    /**
     * Lists the authenticated API contract versions with their related schemas.
     *
     * @param RequestOptions|null $options
     * @return Response<list<ContractVersion>>
     */
    public function contracts(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/contracts',
            true,
            $options,
            Payload::listDecoder(ContractVersion::fromPayload(...), 'contracts'),
        );
    }

    /**
     * Reads one authenticated API contract by its registry key.
     *
     * @param string $contract
     * @param RequestOptions|null $options
     * @return Response<ContractVersion>
     */
    public function contract(#[SensitiveParameter] string $contract, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/contracts/'.PathSegment::encode($contract),
            true,
            $options,
            Payload::fieldDecoder('contract', ContractVersion::fromPayload(...)),
        );
    }

    /**
     * Lists the JSON Schemas available through the authenticated registry.
     *
     * @param RequestOptions|null $options
     * @return Response<list<SchemaRegistryItem>>
     */
    public function schemas(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/schemas',
            true,
            $options,
            Payload::listDecoder(SchemaRegistryItem::fromPayload(...), 'schemas'),
        );
    }

    /**
     * Reads a JSON Schema document from the authenticated registry.
     *
     * @param string $schema
     * @param RequestOptions|null $options
     * @return Response<stdClass>
     */
    public function schema(#[SensitiveParameter] string $schema, #[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/schemas/'.PathSegment::encode($schema),
            true,
            $options,
            static fn (mixed $value, ResponseMetadata $metadata): stdClass =>
            Payload::read($value, $metadata)->object('schema'),
        );
    }

    /**
     * Reads client-specific API health, including account, token, quota, and webhook diagnostics.
     *
     * @param RequestOptions|null $options
     * @return Response<ClientApiHealth>
     */
    public function clientHealth(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/health/client',
            true,
            $options,
            Payload::fieldDecoder('health', ClientApiHealth::fromPayload(...)),
        );
    }

    /**
     * Reads the installation scope catalog, including operation names and grantability.
     *
     * @param RequestOptions|null $options
     * @return Response<list<ApiScope>>
     */
    public function scopes(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get(
            '/private/scopes',
            true,
            $options,
            Payload::listDecoder(ApiScope::fromPayload(...), 'scopes'),
        );
    }

    /**
     * Reads the current token usage, quota reset windows, and exact billing amounts.
     *
     * @param RequestOptions|null $options
     * @return Response<UsageSummary>
     */
    public function usage(#[SensitiveParameter] ?RequestOptions $options = null): Response
    {
        return $this->executor->get('/private/usage', true, $options, UsageSummary::fromPayload(...));
    }
}
