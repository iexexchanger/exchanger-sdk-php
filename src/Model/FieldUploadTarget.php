<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies where to upload a file for a particular route field.
 *
 * Keep the route, field and group together when using its upload token.
 *
 * @see ExchangeDynamicField
 */
final readonly class FieldUploadTarget extends Record
{
    public ?string $endpoint;

    public ?int $directionId;

    public ?int $fieldId;

    public ?string $scope;

    public ?string $group;

    /**
     * Maps direction_id and field_id to separate nullable integers alongside the
     * endpoint.
     *
     * Scope and group retain their own strings so either can be supplied without
     * deriving one from the other.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->endpoint = isset($raw->endpoint) ? Value::text($raw->endpoint) : null;
        $this->directionId = isset($raw->direction_id) ? Value::integer($raw->direction_id) : null;
        $this->fieldId = isset($raw->field_id) ? Value::integer($raw->field_id) : null;
        $this->scope = isset($raw->scope) ? Value::text($raw->scope) : null;
        $this->group = isset($raw->group) ? Value::text($raw->group) : null;
    }
}
