<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Api\Exchange\ExchangeRoute;
use IEXExchanger\Sdk\Api\Exchange\PaymentSystem;
use IEXExchanger\Sdk\Examples\ExampleEnvironment;

require_once __DIR__.'/ExampleEnvironment.php';

$exchange = ExampleEnvironment::client(true)->exchange();
$systems = $exchange->paymentSystems(['per_page' => 10]);
$routes = $exchange->routes(['per_page' => 10]);

ExampleEnvironment::output([
    'payment_systems' => array_map(
        static fn (PaymentSystem $system): array => ['id' => $system->id, 'name' => $system->name],
        $systems->result,
    ),
    'routes' => array_map(
        static fn (ExchangeRoute $route): array => ['id' => $route->id, 'name' => $route->name, 'enabled' => $route->enabled],
        $routes->result,
    ),
]);
