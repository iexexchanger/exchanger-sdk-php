<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\SensitiveString;
use JsonSerializable;
use SensitiveParameter;

/**
 * Describes subscription configuration and its delivery summary.
 */
final readonly class Endpoint implements JsonSerializable
{
    private ?SensitiveString $secret;

    /**
     * Stores the values of this webhook result.
     *
     * @param string $id
     * @param string $name
     * @param string $url
     * @param list<string> $events
     * @param string $status
     * @param string $signingAlgorithm
     * @param string $payloadVersion
     * @param string|null $secretFingerprint
     * @param string|null $secret
     * @param int|null $failureCount
     * @param string|null $lastDeliveryAt
     * @param string|null $lastSuccessAt
     * @param string|null $lastFailureAt
     * @param string|null $createdAt
     * @param string|null $updatedAt
     */
    public function __construct(
        public string $id,
        public string $name,
        #[SensitiveParameter] public string $url,
        public array $events,
        public string $status,
        public string $signingAlgorithm,
        public string $payloadVersion,
        public ?string $secretFingerprint,
        #[SensitiveParameter] ?string $secret,
        public ?int $failureCount,
        public ?string $lastDeliveryAt,
        public ?string $lastSuccessAt,
        public ?string $lastFailureAt,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {
        $this->secret = $secret === null ? null : new SensitiveString($secret);
    }

    /**
     * Hydrates the model from the corresponding response object.
     *
     * @internal
     *
     * @param mixed $payload
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(#[SensitiveParameter] mixed $payload, #[SensitiveParameter] ResponseMetadata $metadata): self
    {
        $data = new Payload($payload, $metadata);

        return new self(
            $data->string('id'),
            $data->string('name'),
            $data->string('url'),
            $data->strings('events'),
            $data->string('status'),
            $data->string('signing_algorithm'),
            $data->string('payload_version'),
            $data->nullableString('secret_fingerprint'),
            $data->nullableString('secret'),
            $data->nullableInteger('failure_count'),
            $data->nullableString('last_delivery_at'),
            $data->nullableString('last_success_at'),
            $data->nullableString('last_failure_at'),
            $data->nullableString('created_at'),
            $data->nullableString('updated_at'),
        );
    }

    /**
     * Returns the one-time signing secret from a creation or rotation receipt.
     *
     * @return string|null
     */
    public function secret(): ?string
    {
        return $this->secret?->reveal();
    }

    /**
     * Exposes configuration diagnostics without revealing the signing secret or callback URL.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => '[REDACTED]',
            'events' => $this->events,
            'status' => $this->status,
            'signingAlgorithm' => $this->signingAlgorithm,
            'payloadVersion' => $this->payloadVersion,
            'secretFingerprint' => $this->secretFingerprint,
            'failureCount' => $this->failureCount,
            'lastDeliveryAt' => $this->lastDeliveryAt,
            'lastSuccessAt' => $this->lastSuccessAt,
            'lastFailureAt' => $this->lastFailureAt,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }

    /**
     * Uses the redacted diagnostic view for JSON logging and inspection.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
