<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes a payment method in the route catalog.
 *
 * Use the directional capabilities to decide where it can appear in a currency
 * picker.
 *
 * @see \IEXExchanger\Sdk\Resources\Catalog::paymentSystems()
 */
final readonly class PaymentSystem extends Record
{
    public int $id;

    public ?string $type;

    public string $name;

    public ?PaymentSystemPayment $payment;

    public ?PaymentSystemCurrency $currency;

    public ?PaymentSystemCodes $codes;

    public ?PaymentSystemPrecision $precision;

    public ?PaymentSystemCapabilities $capabilities;

    public ?PaymentSystemRoutes $routes;

    public ?stdClass $form;

    public ?stdClass $notices;

    public ?stdClass $network;

    public ?PaymentSystemFilters $filters;

    /**
     * @var array<array-key, int>|null
     */
    public ?array $sorting;

    /**
     * Uses the required catalog ID and name as the basis for optional currency, provider
     * and route sections.
     *
     * The sorting map keeps its original keys and accepts only integer positions for
     * each entry.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->type = isset($raw->type) ? Value::text($raw->type) : null;
        $this->name = Value::text($raw->name ?? null);
        $this->payment = isset($raw->payment) ? PaymentSystemPayment::decode($raw->payment) : null;
        $this->currency = isset($raw->currency) ? PaymentSystemCurrency::decode($raw->currency) : null;
        $this->codes = isset($raw->codes) ? PaymentSystemCodes::decode($raw->codes) : null;
        $this->precision = isset($raw->precision) ? PaymentSystemPrecision::decode($raw->precision) : null;
        $this->capabilities = isset($raw->capabilities) ? PaymentSystemCapabilities::decode($raw->capabilities) : null;
        $this->routes = isset($raw->routes) ? PaymentSystemRoutes::decode($raw->routes) : null;
        $this->form = isset($raw->form) ? Value::object($raw->form) : null;
        $this->notices = isset($raw->notices) ? Value::object($raw->notices) : null;
        $this->network = isset($raw->network) ? Value::object($raw->network) : null;
        $this->filters = isset($raw->filters) ? PaymentSystemFilters::decode($raw->filters) : null;
        $this->sorting = isset($raw->sorting) ? Value::entries($raw->sorting, Value::integer(...)) : null;
    }
}
