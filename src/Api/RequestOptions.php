<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api;

use InvalidArgumentException;
use JsonSerializable;
use SensitiveParameter;

/**
 * Controls locale, tracing, and the caller-owned key of a single API operation.
 * Locale availability is resolved by the exchanger installation.
 */
final readonly class RequestOptions implements JsonSerializable
{
    /**
     * Validates optional headers without modifying their values.
     *
     * @param string|null $locale The value to send as X-Locale, or null to inherit the client default.
     * @param string|null $idempotencyKey A durable key to send on a signed write.
     * @param string|null $correlationId A trace identifier shared across related requests and events.
     *
     * @throws InvalidArgumentException If a header value does not match the API contract.
     */
    public function __construct(
        public ?string $locale = null,
        #[SensitiveParameter] public ?string $idempotencyKey = null,
        #[SensitiveParameter] public ?string $correlationId = null,
    ) {
        if ($locale !== null && (strlen($locale) > 64 || preg_match('/\A[A-Za-z0-9]+(?:[-_][A-Za-z0-9]+)*\z/', $locale) !== 1)) {
            throw new InvalidArgumentException('The locale must be a non-empty locale identifier.');
        }

        if ($idempotencyKey !== null && preg_match('/\A[A-Za-z0-9._:-]{8,191}\z/', $idempotencyKey) !== 1) {
            throw new InvalidArgumentException('The idempotency key must contain 8 to 191 characters from the supported ASCII set.');
        }

        if ($correlationId !== null && preg_match('/\A[A-Za-z0-9][A-Za-z0-9._:-]{0,127}\z/', $correlationId) !== 1) {
            throw new InvalidArgumentException('The correlation ID must match the API trace identifier format.');
        }
    }

    /**
     * Returns a copy with the explicit key required by a durable operation.
     *
     * @param string $key The existing key for the operation, including on subsequent attempts.
     * @return self
     *
     * @throws InvalidArgumentException If the key does not match the API contract.
     */
    public function withIdempotencyKey(#[SensitiveParameter] string $key): self
    {
        return new self($this->locale, $key, $this->correlationId);
    }

    /**
     * Hides caller-controlled operation and trace identifiers from routine debugging.
     *
     * @return array{locale: string|null, idempotencyKey: string|null, correlationId: string|null}
     */
    public function __debugInfo(): array
    {
        return [
            'locale' => $this->locale,
            'idempotencyKey' => $this->idempotencyKey === null ? null : '[REDACTED]',
            'correlationId' => $this->correlationId === null ? null : '[REDACTED]',
        ];
    }

    /**
     * Keeps the caller-owned operation key out of generic JSON diagnostics.
     *
     * @return array{locale: string|null, idempotencyKey: string|null, correlationId: string|null}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
