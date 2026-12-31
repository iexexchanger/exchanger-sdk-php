<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\Console;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Page;

require __DIR__.'/Console.php';

/**
 * Read one page each of payment systems and routes with the same page size.
 * Choose an enabled route ID for the quote and form commands. A payment
 * system ID refers to a single side of an exchange.
 */
Console::run(static function (Exchanger $client): array {
    $page = new Page(perPage: 10);
    $systems = [];
    foreach ($client->catalog->paymentSystems($page)->data as $system) {
        $systems[] = ['id' => $system->id, 'name' => $system->name];
    }

    $routes = [];
    foreach ($client->catalog->routes($page)->data as $route) {
        $routes[] = ['id' => $route->id, 'name' => $route->name, 'enabled' => $route->isEnabled];
    }

    return ['payment_systems' => $systems, 'routes' => $routes];
});
