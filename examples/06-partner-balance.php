<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\Console;
use IEXExchanger\Sdk\Exchanger;

require __DIR__.'/Console.php';

/**
 * Read partner statistics with a token that has the statistics scope.
 * Both balances share the reported currency. The payout total counts
 * requests and should never be treated as an amount.
 */
Console::run(static function (Exchanger $client): array {
    $report = $client->partners->statistics()->data;
    $balance = $report->balance;

    return [
        'currency' => $balance->currency,
        'available' => $balance->available,
        'hold' => $balance->hold,
        'payouts' => $report->statistics->payouts->total,
    ];
});
