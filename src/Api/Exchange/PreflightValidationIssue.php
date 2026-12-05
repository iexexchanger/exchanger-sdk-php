<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Carries a stable validation code and its localized explanation.
 *
 * Issue metadata is deliberately open because its fields depend on the failed rule.
 */
final readonly class PreflightValidationIssue
{
    /**
     * Stores one issue while preserving structured rule metadata.
     *
     * @param string|null $field
     * @param string $code
     * @param string $message
     * @param string|null $severity
     * @param stdClass|list<mixed>|null $meta
     */
    public function __construct(
        public ?string $field,
        public string $code,
        public string $message,
        public ?string $severity,
        public stdClass|array|null $meta,
    ) {
    }

    /**
     * Validates known issue fields and retains the original shape of rule metadata.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     *
     * @throws ProtocolException If rule metadata is neither an object nor a list.
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $item = ExchangePayload::object($payload, $metadata);
        $meta = $item->meta ?? null;

        if ($meta !== null && ! $meta instanceof stdClass && (! is_array($meta) || ! array_is_list($meta))) {
            throw new ProtocolException('The exchange field meta must be a JSON object or list.', $metadata);
        }

        return new self(
            field: ExchangePayload::nullableString($item->field ?? null, 'field', $metadata),
            code: ExchangePayload::string($item->code ?? null, 'code', $metadata),
            message: ExchangePayload::string($item->message ?? null, 'message', $metadata),
            severity: ExchangePayload::nullableString($item->severity ?? null, 'severity', $metadata),
            meta: $meta,
        );
    }
}
