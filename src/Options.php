<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Redacted;
use JsonSerializable;
use SensitiveParameter;

/**
 * Selects per-call trace IDs, language and optional write deduplication.
 * Operations with mandatory keys take the key directly in their method signature.
 */
final readonly class Options implements JsonSerializable
{
    use Redacted;

    /**
     * Validates header values before they enter a request or signing input.
     *
     * Omitted trace values let the service supply its own identifiers. A null
     * locale inherits the session default. Use one durable key per logical write.
     *
     * @param string|null $correlationId Identifier shared by related API operations.
     * @param string|null $locale Language preference for this request.
     * @param string|null $requestId Identifier for one HTTP attempt.
     * @param string|null $idempotencyKey Optional key for writes without a mandatory key argument.
     *
     * @throws InputException For values outside the API header syntax.
     */
    public function __construct(
        #[SensitiveParameter] public ?string $correlationId = null,
        #[SensitiveParameter] public ?string $locale = null,
        #[SensitiveParameter] public ?string $requestId = null,
        #[SensitiveParameter] public ?string $idempotencyKey = null,
    ) {
        foreach ([$requestId, $correlationId] as $id) {
            if ($id !== null && preg_match('/\A[A-Za-z0-9][A-Za-z0-9._:-]{0,127}\z/', $id) !== 1) {
                throw new InputException('Invalid request or correlation identifier.');
            }
        }
        self::validateLocale($locale);
        if ($idempotencyKey !== null) {
            self::validateKey($idempotencyKey);
        }
    }

    /**
     * Applies one syntax to both the configuration default and a per-request
     * override. Null omits the header if the caller has no language preference.
     *
     * @param string|null $locale Language preference for the installation or one request.
     * @return void
     *
     * @throws InputException If the value cannot be used as a locale header.
     *
     * @internal
     */
    public static function validateLocale(#[SensitiveParameter] ?string $locale): void
    {
        if ($locale !== null && preg_match('/\A[A-Za-z][A-Za-z0-9_-]{0,63}\z/', $locale) !== 1) {
            throw new InputException('Invalid locale.');
        }
    }

    /**
     * Applies the same key rules to explicit operation arguments and optional keys.
     *
     * Rejects whitespace instead of trimming the supplied key so the value saved
     * by the caller remains identical to the signed and transmitted header.
     *
     * @param string $key Caller-owned identifier persisted with a logical write.
     * @return void
     *
     * @throws InputException When the key falls outside the server's syntax.
     *
     * @internal
     */
    public static function validateKey(#[SensitiveParameter] string $key): void
    {
        if (preg_match('/\A[A-Za-z0-9._:-]{8,191}\z/', $key) !== 1) {
            throw new InputException('An idempotency key must contain 8 to 191 allowed ASCII characters.');
        }
    }
}
