<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Internal\Redacted;
use JsonSerializable;
use SensitiveParameter;

/**
 * Defines search parameters for order history with exact decimal boundaries.
 * Public status keys can be combined with each other or replaced by one internal ID.
 */
final readonly class OrderFilter implements JsonSerializable
{
    use Redacted;

    /**
     * @var array<string, mixed>
     */
    private array $values;

    /**
     * Keeps customer references and dates literal for the server's query parser.
     *
     * @param string|list<string>|null $status
     * @param int|null $statusId Internal status identifier from the installation's dictionary.
     * @param int|null $id Numeric database identifier of a specific order.
     * @param string|null $publicId Order number visible to the customer, retaining any leading zeros.
     * @param string|null $trackingId Tracking reference returned when the order was created.
     * @param string|null $email Customer address used in the original order.
     * @param string|null $fromRequisite Account details on the sending side.
     * @param string|null $toRequisite Account details on the receiving side.
     * @param string|null $createdFrom Start of the creation window, in the format accepted by the API.
     * @param string|null $createdTo End of the creation window, sent without timezone conversion.
     * @param string|null $currency Currency filter as recognized by this installation.
     * @param string|null $amountMin Inclusive lower bound in decimal text.
     * @param string|null $amountMax Inclusive upper bound in decimal text.
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException If a supplied identifier or list of status keys is invalid.
     */
    public function __construct(
        #[SensitiveParameter] string|array|null $status = null,
        ?int $statusId = null,
        ?int $id = null,
        #[SensitiveParameter] ?string $publicId = null,
        #[SensitiveParameter] ?string $trackingId = null,
        #[SensitiveParameter] ?string $email = null,
        #[SensitiveParameter] ?string $fromRequisite = null,
        #[SensitiveParameter] ?string $toRequisite = null,
        #[SensitiveParameter] ?string $createdFrom = null,
        #[SensitiveParameter] ?string $createdTo = null,
        #[SensitiveParameter] ?string $currency = null,
        #[SensitiveParameter] ?string $amountMin = null,
        #[SensitiveParameter] ?string $amountMax = null,
    ) {
        $this->values = array_filter([
            'status' => is_array($status) ? Guard::strings($status) : $status,
            'status_id' => Guard::optionalId($statusId),
            'id' => Guard::optionalId($id),
            'public_id' => $publicId,
            'tracking_id' => $trackingId,
            'email' => $email,
            'from_requisite' => $fromRequisite,
            'to_requisite' => $toRequisite,
            'created_from' => $createdFrom,
            'created_to' => $createdTo,
            'currency' => $currency,
            'amount_min' => $amountMin,
            'amount_max' => $amountMax,
        ], static fn (mixed $item): bool => $item !== null);
    }

    /**
     * Exports the filter for inclusion in a canonical query string.
     *
     * @return array<string, mixed>
     */
    public function parameters(): array
    {
        return $this->values;
    }
}
