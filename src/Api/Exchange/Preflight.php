<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Exchange;

use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use stdClass;

/**
 * Contains the order preflight decision and the inputs required by the route.
 *
 * The local decision has no payment or order side effects. External checks can be deferred until creation.
 */
final readonly class Preflight
{
    /**
     * Stores readiness flags, field errors and the quote used for preflight.
     *
     * @param bool $allowed
     * @param bool $canCreateOrder
     * @param PreflightChecks $checks
     * @param list<PreflightMissingField> $missingFields
     * @param array<string, list<string>> $validationErrors
     * @param list<PreflightValidationIssue> $validationIssues
     * @param Quote $quote
     * @param RouteSnapshot $snapshot
     * @param stdClass $wire The complete extensible JSON object returned by the API.
     */
    public function __construct(
        public bool $allowed,
        public bool $canCreateOrder,
        public PreflightChecks $checks,
        public array $missingFields,
        public array $validationErrors,
        public array $validationIssues,
        public Quote $quote,
        public RouteSnapshot $snapshot,
        public stdClass $wire,
    ) {
    }

    /**
     * Decodes the exchanger's result and validates the stable wire fields.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $payload, ResponseMetadata $metadata): self
    {
        $payload = ExchangePayload::object($payload, $metadata);

        $errors = $payload->validation_errors ?? null;
        if ($errors === []) {
            $errors = new stdClass();
        }

        $errorFields = get_object_vars(ExchangePayload::object($errors, $metadata));
        $validationErrors = [];
        foreach ($errorFields as $field => $messages) {
            if (! is_string($field)) {
                throw new ProtocolException('A validation field name must be a string.', $metadata);
            }

            $validationErrors[$field] = ExchangePayload::mapList(
                $messages,
                $metadata,
                static fn (mixed $message): string => ExchangePayload::string($message, 'validation_errors', $metadata),
            );
        }

        return new self(
            allowed: ExchangePayload::boolean($payload->allowed ?? null, 'allowed', $metadata),
            canCreateOrder: ExchangePayload::boolean($payload->can_create_order ?? null, 'can_create_order', $metadata),
            checks: PreflightChecks::fromPayload($payload->checks ?? null, $metadata),
            missingFields: ExchangePayload::mapList($payload->missing_fields ?? null, $metadata, PreflightMissingField::fromPayload(...)),
            validationErrors: $validationErrors,
            validationIssues: ExchangePayload::mapList($payload->validation_issues ?? null, $metadata, PreflightValidationIssue::fromPayload(...)),
            quote: Quote::fromPayload($payload->quote ?? null, $metadata),
            snapshot: RouteSnapshot::fromPayload($payload->snapshot ?? null, $metadata),
            wire: $payload,
        );
    }
}
