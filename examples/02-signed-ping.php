<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\Console;
use IEXExchanger\Sdk\Exchanger;

require __DIR__.'/Console.php';

/**
 * Check the token and signing secret with one authenticated request.
 * Save the request ID for support. Check individual resource permissions
 * separately because a successful ping does not establish those permissions.
 */
Console::run(static function (Exchanger $client): array {
    $ping = $client->system->authenticate();

    return ['status' => $ping->data->status, 'request_id' => $ping->meta->requestId];
});
