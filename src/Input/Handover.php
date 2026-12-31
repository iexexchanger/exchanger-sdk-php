<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Selects one cash handover method published by a city-enabled route.
 * Each factory includes only the fields accepted for its delivery mode.
 */
final readonly class Handover extends Body
{
    /**
     * Chooses one of the offices advertised for the selected city.
     *
     * @param int $id Office selected from those available for the route.
     * @return self The office reference without a customer-provided address.
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException When the selected office ID is not positive.
     */
    public static function office(int $id): self
    {
        return new self(['method' => 'office', 'office_id' => Guard::positive($id)]);
    }

    /**
     * Supplies a delivery address for a courier-enabled route.
     *
     * @param string $address Full delivery address entered by the customer.
     * @return self An address-based handover without an office identifier.
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException When the address is blank or exceeds 1,000 characters.
     */
    public static function courier(#[SensitiveParameter] string $address): self
    {
        return new self(['method' => 'courier', 'address' => Guard::text($address, 1_000)]);
    }

    /**
     * Leaves delivery arrangements to the exchange operator.
     *
     * @return self A method-only selection without an address or office ID.
     */
    public static function agreement(): self
    {
        return new self(['method' => 'agreement']);
    }
}
