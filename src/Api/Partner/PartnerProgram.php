<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes the current referral program and its minimum accrual threshold.
 */
final readonly class PartnerProgram
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $id
     * @param string|null $name
     * @param string|null $title
     * @param string|null $description
     * @param int|float $percent
     * @param string $minimumAccrual
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?string $title,
        public ?string $description,
        public int|float $percent,
        public string $minimumAccrual,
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
            id: $payload->integer('id'),
            name: $payload->nullableString('name'),
            title: $payload->nullableString('title'),
            description: $payload->nullableString('description'),
            percent: $payload->number('percent'),
            minimumAccrual: $payload->decimal('minimum_accrual'),
        );
    }
}
