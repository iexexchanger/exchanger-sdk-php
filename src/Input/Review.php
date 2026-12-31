<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Submits one customer review, identifying the completed order exactly once.
 * Publication and moderation are determined by the exchange.
 */
final readonly class Review extends Body
{
    /**
     * Accepts a public order identifier or a tracking reference and optional scores.
     *
     * @param string $name Public author name, up to 40 characters.
     * @param string $text Review for the selected order, up to 200 characters.
     * @param int|string|null $orderId Public order reference, serialized as a string.
     * @param string|null $trackingId Alternative reference when the tracking ID is available.
     * @param int|null $rating Overall score from one to five.
     * @param int|null $rateSpeed Separate score for processing speed on the same scale.
     *
     * @throws InputException If the reference is ambiguous or the text or scores exceed the review limits.
     */
    public function __construct(
        #[SensitiveParameter] string $name,
        #[SensitiveParameter] string $text,
        #[SensitiveParameter] string|int|null $orderId = null,
        #[SensitiveParameter] ?string $trackingId = null,
        ?int $rating = null,
        ?int $rateSpeed = null,
    ) {
        if (($orderId === null) === ($trackingId === null)) {
            throw new InputException('Select exactly one order reference.');
        }
        foreach ([$rating, $rateSpeed] as $score) {
            if ($score !== null && ($score < 1 || $score > 5)) {
                throw new InputException('Review scores must be between 1 and 5.');
            }
        }
        parent::__construct([
            'name' => Guard::text($name, 40),
            'text' => Guard::text($text, 200),
            'order_id' => $orderId === null ? null : Guard::text((string) $orderId),
            'tracking_id' => $trackingId === null ? null : Guard::text($trackingId),
            'rating' => $rating,
            'rate_speed' => $rateSpeed,
        ]);
    }
}
