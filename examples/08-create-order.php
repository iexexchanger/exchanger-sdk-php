<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\Console;
use IEXExchanger\Sdk\Exchanger;

require __DIR__.'/Console.php';

/**
 * Submit one previously saved request with its original operation key.
 * Enable writes explicitly after confirming the target installation. Check
 * the replay flag in the response. After a timeout, the outcome may be unknown
 * and changing the key could create a second order.
 */
Console::run(static function (Exchanger $client): array {
    if (getenv('IEX_SDK_ALLOW_WRITES') !== '1') {
        Console::stop('Creating an order requires IEX_SDK_ALLOW_WRITES=1.');
    }

    $key = Console::required('IEX_SDK_IDEMPOTENCY_KEY');
    $path = realpath(Console::required('IEX_SDK_ORDER_BODY_FILE'));
    if ($path === false || !is_file($path) || !is_readable($path)) {
        Console::stop('Supply a readable regular order file.');
    }

    $limit = 1024 * 1024;
    $saved = file_get_contents($path, length: $limit + 1);
    if ($saved === false || $saved === '' || strlen($saved) > $limit) {
        Console::stop('Supply a nonempty order file up to 1 MiB.');
    }

    // A retry uses this same key and original JSON, including any whitespace.
    $confirmation = $client->exchange->submit($saved, key: $key);

    return [
        'public_id' => $confirmation->data->publicId,
        'replayed' => $confirmation->meta->idempotencyReplayed,
        'request_id' => $confirmation->meta->requestId,
    ];
});
