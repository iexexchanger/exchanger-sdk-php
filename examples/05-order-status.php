<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\ExampleEnvironment;

require_once __DIR__.'/ExampleEnvironment.php';

$orderId = ExampleEnvironment::required('IEX_SDK_ORDER_ID');
$response = ExampleEnvironment::client(true)->orders()->get($orderId);

ExampleEnvironment::output([
    'public_id' => $response->result->publicId,
    'state' => $response->result->status->key,
    'give' => $response->result->give,
    'receive' => $response->result->receive,
    'request_id' => $response->metadata->requestId,
]);
