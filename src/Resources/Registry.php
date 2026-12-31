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
 * The Registry resource discovers versioned API contracts and the JSON Schemas they reference.
 * Choose the public or signed registry consistently when following keys between entries.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$registry
 */
final readonly class Registry
{
    /**
     * Binds public discovery and authenticated contract inspection to one installation. The
     * selected operation determines whether the client signs the lookup.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Lists the contract versions advertised to anonymous consumers.
     *
     * Inspect each key, version and stability label before choosing a contract. The response
     * links to schema keys, so a discovery request can populate a selector without downloading
     * the schema documents.
     *
     * @param Options|null $options
     * @return Response<list<Model\ContractVersion>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The public registry may be unavailable on the
     *     selected installation.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Registry::publicContract()
     */
    public function publicContracts(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::RegistryPublicContracts,
            Value::field('contracts', Value::listOf(Model\ContractVersion::decode(...))),
            options: $options,
        );
    }

    /**
     * Retrieves one published contract by its registry key without authentication.
     *
     * Use its version, declared headers and schema identifiers to prepare an integration. An
     * unknown key fails the lookup. Refresh the public index before assuming the installation
     * publishes that contract.
     *
     * @param string $contract Contract key as returned by the corresponding registry index.
     * @param Options|null $options
     * @return Response<Model\ContractVersion>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The key must identify a contract in the public
     *     registry.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Registry::publicContracts()
     */
    public function publicContract(
        #[SensitiveParameter] string $contract,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::RegistryPublicContract,
            Value::field('contract', Model\ContractVersion::decode(...)),
            path: ['contract' => $contract],
            options: $options,
        );
    }

    /**
     * Lists anonymously discoverable schema keys and their parent contracts.
     *
     * Use the returned content type and version to choose a document. The registry contains
     * descriptions and references, so fetch the selected key separately when a validator needs
     * the document itself.
     *
     * @param Options|null $options
     * @return Response<list<Model\SchemaRegistryItem>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The anonymous schema index must be available at the
     *     configured origin.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Registry::publicSchema()
     */
    public function publicSchemas(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::RegistryPublicSchemas,
            Value::field('schemas', Value::listOf(Model\SchemaRegistryItem::decode(...))),
            options: $options,
        );
    }

    /**
     * Fetches the public JSON Schema for a selected schema key.
     *
     * Pass the key from the public index as a single path value. The result contains the
     * schema document. The SDK leaves application payload validation against that document to
     * the caller.
     *
     * @param string $schema Schema key from the index, without URL encoding.
     * @param Options|null $options
     * @return Response<Model\SchemaDocument>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The key must identify a published schema in the
     *     public index.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Registry::publicSchemas()
     */
    public function publicSchema(
        #[SensitiveParameter] string $schema,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::RegistryPublicSchema,
            Value::field('schema', Model\SchemaDocument::decode(...)),
            path: ['schema' => $schema],
            options: $options,
        );
    }

    /**
     * Reads the contract index through the authenticated registry.
     *
     * Compare the reported version and stability of each contract with the integration's
     * supported versions. A permissions failure belongs to this credential set and does not
     * trigger an anonymous lookup.
     *
     * @param Options|null $options
     * @return Response<list<Model\ContractVersion>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The token needs contract or scope catalog access to
     *     query this registry.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Registry::contract()
     */
    public function contracts(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::RegistryContracts,
            Value::field('contracts', Value::listOf(Model\ContractVersion::decode(...))),
            options: $options,
        );
    }

    /**
     * Loads the signed registry entry for a specific contract key.
     *
     * Use its required headers and schema references when checking an authenticated
     * integration. If the key is no longer available, rediscover it in the signed contract
     * list before changing request formats.
     *
     * @param string $contract Contract key as returned by the corresponding registry index.
     * @param Options|null $options
     * @return Response<Model\ContractVersion>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The contract key must be visible to the current
     *     token.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Registry::contracts()
     */
    public function contract(
        #[SensitiveParameter] string $contract,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::RegistryContract,
            Value::field('contract', Model\ContractVersion::decode(...)),
            path: ['contract' => $contract],
            options: $options,
        );
    }

    /**
     * Discovers the JSON Schemas visible through the authenticated registry.
     *
     * Match a document to its contract and version before fetching it. Cache the index by
     * installation and access context to avoid mixing documents from different registries.
     *
     * @param Options|null $options
     * @return Response<list<Model\SchemaRegistryItem>>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Schema discovery requires schema, contract or scope
     *     catalog access.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Registry::schema()
     */
    public function schemas(
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::RegistrySchemas,
            Value::field('schemas', Value::listOf(Model\SchemaRegistryItem::decode(...))),
            options: $options,
        );
    }

    /**
     * Downloads one schema document using the current account's credentials.
     *
     * Take the key from the signed schema index. A rejected lookup leaves no document to
     * validate against. Retain the contract version alongside the document if it will be used
     * offline.
     *
     * @param string $schema Schema key from the index, without URL encoding.
     * @param Options|null $options
     * @return Response<Model\SchemaDocument>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Unknown or inaccessible schema keys can fail the
     *     signed lookup.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Registry::schemas()
     */
    public function schema(
        #[SensitiveParameter] string $schema,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::RegistrySchema,
            Value::field('schema', Model\SchemaDocument::decode(...)),
            path: ['schema' => $schema],
            options: $options,
        );
    }
}
