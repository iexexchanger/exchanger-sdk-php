<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\Console;
use IEXExchanger\Sdk\Exchanger;

require __DIR__.'/Console.php';

/**
 * Probe the installation configured in IEX_SDK_ORIGIN with the public client.
 * The server name helps confirm the destination before loading credentials.
 * A successful check establishes reachability only.
 */
Console::run(static function (Exchanger $client): array {
    $ping = $client->system->check();

    return ['site' => $ping->data->siteName, 'status' => $ping->data->status];
}, signed: false);
