<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Webhooks\Verifier;

require dirname(__DIR__).'/vendor/autoload.php';

/**
 * Serve POST /webhook with the subscription secret alone. A successful response
 * acknowledges an authenticated event without performing any business action.
 * Reject other routes and methods before reading the notification body.
 */
if (($_SERVER['REQUEST_URI'] ?? '') !== '/webhook') {
    http_response_code(404);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$secret = getenv('IEX_SDK_WEBHOOK_SECRET');
if ($secret === false || trim($secret) === '' || !function_exists('getallheaders')) {
    http_response_code(503);
    exit;
}

$limit = Verifier::DEFAULT_MAX_BODY_BYTES;
$headers = getallheaders();
$bytes = file_get_contents('php://input', length: $limit + 1);
if ($bytes === false) {
    http_response_code(400);
    exit;
}
if (strlen($bytes) > $limit) {
    http_response_code(413);
    exit;
}

// Authenticate the original request before inspecting any of its fields.
$verifier = new Verifier($secret);
$event = $verifier->verify($headers, $bytes);
if ($event === null) {
    http_response_code(401);
    exit;
}

// A production handler must durably deduplicate event IDs before applying changes.
header('Content-Type: application/json');
echo json_encode(['id' => $event->id, 'type' => $event->type], JSON_THROW_ON_ERROR);
