<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Groups route inputs by sender, recipient, direction and customer.
 *
 * Keep the groups separate when transferring answers to an order.
 *
 * @see OperationRules
 * @see RouteCapabilities
 */
final readonly class ExchangeDynamicFields extends Record
{
    /**
     * @var list<ExchangeDynamicField>
     */
    public array $directionFields;

    /**
     * @var list<ExchangeDynamicField>
     */
    public array $fieldsIn;

    /**
     * @var list<ExchangeDynamicField>
     */
    public array $fieldsOut;

    /**
     * @var list<ExchangeDynamicField>
     */
    public array $userFields;

    /**
     * @var list<stdClass>
     */
    public array $checkboxAgreements;

    /**
     * Decodes each supplied field group as a list of ExchangeDynamicField instances and
     * initializes missing groups to empty lists.
     *
     * Checkbox agreements retain their original object structure because they do not use
     * the field descriptor format.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->directionFields = isset($raw->direction_fields) ? Value::items($raw->direction_fields, ExchangeDynamicField::decode(...)) : [];
        $this->fieldsIn = isset($raw->fields_in) ? Value::items($raw->fields_in, ExchangeDynamicField::decode(...)) : [];
        $this->fieldsOut = isset($raw->fields_out) ? Value::items($raw->fields_out, ExchangeDynamicField::decode(...)) : [];
        $this->userFields = isset($raw->user_fields) ? Value::items($raw->user_fields, ExchangeDynamicField::decode(...)) : [];
        $this->checkboxAgreements = isset($raw->checkbox_agreements) ? Value::items($raw->checkbox_agreements, Value::object(...)) : [];
    }
}
