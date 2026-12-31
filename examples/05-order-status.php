<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\Console;
use IEXExchanger\Sdk\Exchanger;

require __DIR__.'/Console.php';

/**
 * Look up the order reference supplied in IEX_SDK_ORDER_ID without converting
 * it to a number. Display the state key and amounts only alongside the public
 * ID so the terminal never receives customer details or checkout links.
 */
Console::run(static function (Exchanger $client): array {
    $order = $client->orders->find(Console::required('IEX_SDK_ORDER_ID'))->data;

    return [
        'public_id' => $order->publicId,
        'state' => $order->status->key,
        'give' => $order->amounts->give,
        'receive' => $order->amounts->receive,
    ];
});
