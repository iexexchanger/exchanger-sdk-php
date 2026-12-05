<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\ExampleEnvironment;

require_once __DIR__.'/ExampleEnvironment.php';

ExampleEnvironment::requireWritesEnabled();

$filename = ExampleEnvironment::required('IEX_SDK_ORDER_BODY_FILE');
$operationKey = ExampleEnvironment::required('IEX_SDK_IDEMPOTENCY_KEY');
$body = file_get_contents($filename, false, null, 0, 1_048_577);
if ($body === false || strlen($body) > 1_048_576) {
    throw new RuntimeException('The prepared order body must be readable and at most 1 MiB.');
}

$decoded = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
if (!$decoded instanceof stdClass) {
    throw new RuntimeException('The prepared order body must be a JSON object.');
}

// Reuse these exact bytes and the same key after a transport failure of unknown outcome.
$response = ExampleEnvironment::client(true)->orders()->create($body, $operationKey);

ExampleEnvironment::output([
    'public_id' => $response->result->publicId,
    'request_id' => $response->metadata->requestId,
    'idempotency_replayed' => $response->metadata->idempotencyReplayed,
]);
