<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes one route operation and the scopes that can authorize it.
 *
 * An available operation can still be unavailable to the current token.
 *
 * @see RouteCapabilities
 */
final readonly class RouteCapabilityAction extends Record
{
    public bool $available;

    public ?bool $authorized;

    public string $method;

    public string $endpoint;

    public string $scope;

    /**
     * @var list<string>|null
     */
    public ?array $requiredScopesAny;

    /**
     * Combines the HTTP method and endpoint with the declared scope and any alternative
     * scopes.
     *
     * The optional authorized value remains independent of the required available flag
     * to preserve an unknown authorization decision.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->available = Value::flag($raw->available ?? null);
        $this->authorized = isset($raw->authorized) ? Value::flag($raw->authorized) : null;
        $this->method = Value::text($raw->method ?? null);
        $this->endpoint = Value::text($raw->endpoint ?? null);
        $this->scope = Value::text($raw->scope ?? null);
        $this->requiredScopesAny = isset($raw->required_scopes_any) ? Value::items($raw->required_scopes_any, Value::text(...)) : null;
    }
}
