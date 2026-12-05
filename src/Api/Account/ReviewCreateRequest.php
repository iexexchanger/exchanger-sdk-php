<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Account;

use InvalidArgumentException;

/**
 * Supplies review text and identifies the reviewed order through exactly one reference.
 */
final readonly class ReviewCreateRequest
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
        public string $name,
        public string $text,
        public string|int|null $orderId = null,
        public ?string $trackingId = null,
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
}
