<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use InvalidArgumentException;
use JsonSerializable;
use SensitiveParameter;

/**
 * Supplies review text and identifies the reviewed order through exactly one reference.
 */
final readonly class ReviewCreateRequest implements JsonSerializable
{
    /**
     * Binds the review to an order without converting its public identifier to a number.
     *
     * @param string $name
     * @param string $text
     * @param string|int|null $orderId
     * @param string|null $trackingId
     * @param int|null $rating
     * @param int|null $rateSpeed Legacy rating field accepted by the server.
     *
     * @throws InvalidArgumentException If both order references are supplied or both are absent.
     */
    public function __construct(
        #[SensitiveParameter] public string $name,
        #[SensitiveParameter] public string $text,
        #[SensitiveParameter] public string|int|null $orderId = null,
        #[SensitiveParameter] public ?string $trackingId = null,
        public ?int $rating = null,
        public ?int $rateSpeed = null,
    ) {
        if (($orderId === null) === ($trackingId === null)) {
            throw new InvalidArgumentException('A review requires either an order ID or a tracking ID.');
        }
    }

    /**
     * Builds the review body with the selected order reference and optional ratings.
     *
     * @internal
     *
     * @return array<string, int|string>
     */
    public function toPayload(): array
    {
        $payload = ['name' => $this->name, 'text' => $this->text];

        if ($this->orderId !== null) {
            $payload['order_id'] = (string) $this->orderId;
        }
        if ($this->trackingId !== null) {
            $payload['tracking_id'] = $this->trackingId;
        }
        if ($this->rating !== null) {
            $payload['rating'] = $this->rating;
        }
        if ($this->rateSpeed !== null) {
            $payload['rate_speed'] = $this->rateSpeed;
        }

        return $payload;
    }

    /**
     * Omits customer text and order references from routine object debugging.
     *
     * @return array{name: string, text: string, orderId: string, trackingId: string, rating: int|null, rateSpeed: int|null}
     */
    public function __debugInfo(): array
    {
        return [
            'name' => '[REDACTED]',
            'text' => '[REDACTED]',
            'orderId' => '[REDACTED]',
            'trackingId' => '[REDACTED]',
            'rating' => $this->rating,
            'rateSpeed' => $this->rateSpeed,
        ];
    }

    /**
     * Uses the existing redacted shape for generic JSON diagnostics.
     *
     * @return array{name: string, text: string, orderId: string, trackingId: string, rating: int|null, rateSpeed: int|null}
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
