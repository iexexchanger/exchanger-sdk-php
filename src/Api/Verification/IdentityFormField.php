<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Verification;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;
use stdClass;

/**
 * Describes a field configured by the installation, including its key, options, and validation data.
 */
final readonly class IdentityFormField
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param string $key
     * @param string $type
     * @param string $label
     * @param string|null $placeholder
     * @param string|null $helpText
     * @param bool $required
     * @param int $sort
     * @param list<IdentityFormOption> $options
     * @param stdClass|array{} $validation
     */
    public function __construct(
        public string $key,
        public string $type,
        public string $label,
        public ?string $placeholder,
        public ?string $helpText,
        public bool $required,
        public int $sort,
        public array $options,
        public stdClass|array $validation,
    ) {
    }

    /**
     * Decodes the result without interpreting server-owned identifiers or presentation values.
     *
     * @internal
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            key: $payload->string('key'),
            type: $payload->string('type'),
            label: $payload->string('label'),
            placeholder: $payload->nullableString('placeholder'),
            helpText: $payload->nullableString('help_text'),
            required: $payload->boolean('required'),
            sort: $payload->integer('sort'),
            options: $payload->map('options', IdentityFormOption::fromPayload(...)),
            validation: $payload->value('validation') === [] ? [] : $payload->object('validation'),
        );
    }
}
