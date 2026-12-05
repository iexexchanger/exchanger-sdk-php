<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Api\Exchange\QuoteRequest;
use IEXExchanger\Sdk\Examples\ExampleEnvironment;

require_once __DIR__.'/ExampleEnvironment.php';

$pricing = new QuoteRequest(
    amount: ExampleEnvironment::required('IEX_SDK_AMOUNT'),
    routeId: ExampleEnvironment::positiveId('IEX_SDK_ROUTE_ID'),
);
$response = ExampleEnvironment::client(true)->exchange()->quote($pricing);

ExampleEnvironment::output([
    'route_id' => $response->result->quote->route->id,
    'give' => $response->result->quote->give,
    'receive' => $response->result->quote->receive,
    'rate' => $response->result->quote->rate,
    'request_id' => $response->metadata->requestId,
]);
