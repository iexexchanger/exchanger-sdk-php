<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\ExampleEnvironment;

require_once __DIR__.'/ExampleEnvironment.php';

$response = ExampleEnvironment::client(true)->platform()->privatePing();

ExampleEnvironment::output([
    'status' => $response->result->status,
    'site_name' => $response->result->siteName,
    'request_id' => $response->metadata->requestId,
]);
