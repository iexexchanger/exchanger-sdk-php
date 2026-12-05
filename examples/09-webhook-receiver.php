<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Api\Webhooks\Verifier;
use IEXExchanger\Sdk\Examples\ExampleEnvironment;

require_once __DIR__.'/ExampleEnvironment.php';

if (PHP_SAPI !== 'cli-server') {
    throw new RuntimeException('Run this example with the PHP built-in web server.');
}

if (($_SERVER['REQUEST_METHOD'] ?? null) !== 'POST') {
    http_response_code(405);
    header('Allow: POST');

    return;
}

$maximumBodyBytes = Verifier::DEFAULT_MAX_BODY_BYTES;
$body = file_get_contents('php://input', false, null, 0, $maximumBodyBytes + 1);
if ($body === false || strlen($body) > $maximumBodyBytes) {
    http_response_code(413);

    return;
}

$rawHeaders = getallheaders();
$headers = [];
if (is_array($rawHeaders)) {
    foreach ($rawHeaders as $name => $value) {
        if (is_string($name) && is_string($value)) {
            $headers[$name] = $value;
        }
    }
}

$notification = (new Verifier(ExampleEnvironment::secret('IEX_SDK_WEBHOOK_SECRET')))
    ->verify($headers, $body);
if ($notification === null) {
    http_response_code(401);

    return;
}

// Persist the authenticated event ID with a unique constraint before processing it.
header('Content-Type: application/json');
ExampleEnvironment::output(['event_id' => $notification->id, 'type' => $notification->type]);
