<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\ExampleEnvironment;

require_once __DIR__.'/ExampleEnvironment.php';

$response = ExampleEnvironment::client(false)->platform()->ping();

ExampleEnvironment::output([
    'status' => $response->result->status,
    'site_name' => $response->result->siteName,
    'time' => $response->result->time,
    'request_id' => $response->metadata->requestId,
]);
