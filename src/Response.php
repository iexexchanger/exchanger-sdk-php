<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use IEXExchanger\Sdk\Internal\Redacted;
use JsonSerializable;
use LogicException;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * Combines the decoded result for a single operation with its trace and original
 * HTTP entity. Call raw() only when a consumer needs an exact snapshot or a field
 * absent from the typed result. The bytes can contain credentials or customer data.
 *
 * @template-covariant T
 */
final readonly class Response implements JsonSerializable
{
    use Redacted;

    private SensitiveParameterValue $wireBytes;

    /**
     * Captures a successful API reply once its envelope and result have passed
     * validation. Pagination and trace information are available independently
     * of the resource-specific model.
     *
     * @param T $data Typed model or list returned by the selected operation.
     * @param Metadata $meta HTTP controls and the decoded meta object.
     * @param string $message Localized server text, unsuitable for unescaped display.
     * @param string $raw Complete JSON envelope before parsing.
     */
    public function __construct(
        #[SensitiveParameter] public mixed $data,
        #[SensitiveParameter] public Metadata $meta,
        #[SensitiveParameter] public string $message,
        #[SensitiveParameter] string $raw,
    ) {
        $this->wireBytes = new SensitiveParameterValue($raw);
    }

    /**
     * Reads the unmodified response on demand. PHP exports can evaluate virtual
     * property getters, so an explicit method keeps one-time secrets out of
     * native object dumps while preserving access to the original bytes.
     *
     * @return string The exact JSON envelope, including unmodeled extensions.
     */
    public function raw(): string
    {
        /** @var string $bytes */
        $bytes = $this->wireBytes->getValue();

        return $bytes;
    }

    /**
     * Rejects persistence of the entire envelope. Select the specific fields
     * required by an asynchronous job and store them appropriately instead.
     *
     * @return never
     *
     * @throws LogicException Whenever serialization is attempted.
     */
    public function __serialize(): never
    {
        throw new LogicException('API responses cannot be serialized.');
    }
}
