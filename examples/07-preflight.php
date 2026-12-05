<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Api\Exchange\CreateOrderRequest;
use IEXExchanger\Sdk\Api\Exchange\QuoteRequest;
use IEXExchanger\Sdk\Examples\ExampleEnvironment;

require_once __DIR__.'/ExampleEnvironment.php';

$client = ExampleEnvironment::client(true);
$pricing = new QuoteRequest(
    amount: ExampleEnvironment::required('IEX_SDK_AMOUNT'),
    routeId: ExampleEnvironment::positiveId('IEX_SDK_ROUTE_ID'),
);
$quote = $client->exchange()->quote($pricing)->result;
$input = new CreateOrderRequest(
    quote: $pricing,
    fromRequisite: ExampleEnvironment::optional('IEX_SDK_FROM_REQUISITE'),
    toRequisite: ExampleEnvironment::optional('IEX_SDK_TO_REQUISITE'),
    snapshot: $quote->snapshot,
);
$preflight = $client->orders()->preflight($input)->result;

// Preflight is read-only; adapt additional fields to the route's published contract.
ExampleEnvironment::output([
    'allowed' => $preflight->allowed,
    'can_create_order' => $preflight->canCreateOrder,
    'missing_fields' => $preflight->missingFields,
    'validation_issues' => $preflight->validationIssues,
]);
