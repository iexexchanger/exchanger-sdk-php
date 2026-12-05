<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\ExampleEnvironment;

require_once __DIR__.'/ExampleEnvironment.php';

$response = ExampleEnvironment::client(true)->partner()->statistics();

ExampleEnvironment::output([
    'available' => $response->result->balance->available,
    'hold' => $response->result->balance->hold,
    'currency' => $response->result->balance->currency,
    'payouts' => $response->result->statistics->payouts->total,
]);
