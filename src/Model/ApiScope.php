<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes one permission, its risk classification and the endpoints it covers.
 *
 * Listing a scope does not grant it to the current token.
 *
 * @see ApiTokenSummary
 * @see \IEXExchanger\Sdk\Resources\System::scopes()
 */
final readonly class ApiScope extends Record
{
    public string $scope;

    public string $group;

    public string $title;

    public string $description;

    public string $risk;

    public bool $grantable;

    /**
     * @var list<string>
     */
    public array $endpoints;

    /**
     * Validates the group, risk and descriptive labels alongside the scope identifier.
     *
     * Each endpoint must be a string, and the grantable flag is read independently of
     * the number of endpoints.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->scope = Value::text($raw->scope ?? null);
        $this->group = Value::text($raw->group ?? null);
        $this->title = Value::text($raw->title ?? null);
        $this->description = Value::text($raw->description ?? null);
        $this->risk = Value::text($raw->risk ?? null);
        $this->grantable = Value::flag($raw->grantable ?? null);
        $this->endpoints = Value::items($raw->endpoints ?? null, Value::text(...));
    }
}
