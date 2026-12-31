<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Exception;

use IEXExchanger\Sdk\Internal\Redacted;
use IEXExchanger\Sdk\Metadata;
use JsonSerializable;
use RuntimeException;
use SensitiveParameter;

/**
 * Signals an unusable HTTP response, invalid envelope or inconsistent resource result.
 * Available trace metadata is retained even when a proxy returned invalid JSON.
 */
final class ProtocolException extends RuntimeException implements JsonSerializable
{
    use Redacted;

    /**
     * Exposes only SDK-authored diagnostics via the ordinary exception message.
     * The session attaches the response trace to errors raised by nested decoders.
     *
     * @param string $message SDK explanation without raw result or header values.
     * @param Metadata|null $meta Available HTTP trace, absent during standalone decoding.
     */
    public function __construct(
        #[SensitiveParameter] string $message,
        #[SensitiveParameter] public readonly ?Metadata $meta = null,
    ) {
        parent::__construct($message);
    }
}
