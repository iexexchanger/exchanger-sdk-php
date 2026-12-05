<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use JsonException;
use LogicException;
use SensitiveParameter;
use stdClass;

/**
 * Carries a server-issued proof of a route's terms and expiry.
 *
 * The exact signed date strings and all snapshot fields are forwarded when
 * creating an order. Obtain a fresh snapshot after it expires.
 */
final readonly class RouteSnapshot
{
    /**
     * Stores stable fields alongside an immutable serialization of the complete snapshot.
     *
     * @param string $version
     * @param int $routeId
     * @param string $hash
     * @param string $expirySignature
     * @param string $generatedAt
     * @param string $expiresAt
     * @param string $json
     */
    private function __construct(
        public string $version,
        public int $routeId,
        public string $hash,
        public string $expirySignature,
        public string $generatedAt,
        public string $expiresAt,
        private string $json,
    ) {
    }

    /**
     * Reads a snapshot without reformatting the signed dates or removing extension properties.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     *
     * @throws ProtocolException If the supplied object cannot be represented in JSON.
     */
    public static function fromPayload(#[SensitiveParameter] mixed $payload, #[SensitiveParameter] ResponseMetadata $metadata): self
    {
        $payload = ExchangePayload::object($payload, $metadata);

        try {
            return new self(
                version: ExchangePayload::string($payload->version ?? null, 'version', $metadata),
                routeId: ExchangePayload::integer($payload->route_id ?? null, 'route_id', $metadata),
                hash: ExchangePayload::string($payload->hash ?? null, 'hash', $metadata),
                expirySignature: ExchangePayload::string($payload->expiry_signature ?? null, 'expiry_signature', $metadata),
                generatedAt: ExchangePayload::string($payload->generated_at ?? null, 'generated_at', $metadata),
                expiresAt: ExchangePayload::string($payload->expires_at ?? null, 'expires_at', $metadata),
                json: json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
            );
        } catch (JsonException) {
            // JSON can decode an overflowing exponent to INF, which cannot be
            // encoded again. Discard the native trace containing the snapshot.
            throw new ProtocolException('The exchange route snapshot cannot be represented as JSON.', $metadata);
        }
    }

    /**
     * Returns a fresh object so callers cannot mutate a snapshot held by another request.
     *
     * @return stdClass
     */
    public function toPayload(): stdClass
    {
        $payload = json_decode($this->json, false, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        if (!$payload instanceof stdClass) {
            throw new LogicException('The stored route snapshot has an invalid shape.');
        }

        return $payload;
    }
}
