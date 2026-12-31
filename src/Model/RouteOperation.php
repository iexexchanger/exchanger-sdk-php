<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use SensitiveParameter;
use stdClass;

/**
 * Groups operation-specific attributes returned alongside a resolved direction.
 *
 * Use the city data here when constructing a cash exchange form.
 *
 * @see ExchangeRouteDetail
 * @see OperationContract
 */
final readonly class RouteOperation extends Record
{
    public ?RouteAttributes $attributes;

    /**
     * Delegates the attributes section to RouteAttributes whenever the server includes
     * it.
     *
     * Omission leaves the section null so an operation without attributes does not
     * acquire an artificial city map.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->attributes = isset($raw->attributes) ? RouteAttributes::decode($raw->attributes) : null;
    }
}
