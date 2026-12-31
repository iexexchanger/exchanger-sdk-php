<?php

declare(strict_types=1);

/**
 * Serves deterministic loopback responses for the default Guzzle transport test.
 * All credentials in this fixture are synthetic and confined to the test process.
 */

$requestUri = $_SERVER['REQUEST_URI'] ?? null;
$path = parse_url(is_string($requestUri) ? $requestUri : '', PHP_URL_PATH);
$locale = $_SERVER['HTTP_X_LOCALE'] ?? null;

/**
 * Reconstructs the canonical request on the receiving side using independent
 * fixture expectations. In particular, the upload digest comes from PHP's
 * received file after the multipart framing has been removed.
 */
$validSignature = static function (string $method, string $path, string $digest, string $key): bool {
    $rawTimestamp = $_SERVER['HTTP_X_API_TIMESTAMP'] ?? null;
    $timestamp = is_string($rawTimestamp) ? $rawTimestamp : '';
    $rawNonce = $_SERVER['HTTP_X_API_NONCE'] ?? null;
    $nonce = is_string($rawNonce) ? $rawNonce : '';
    $rawSignature = $_SERVER['HTTP_X_API_SIGNATURE'] ?? null;
    $signature = is_string($rawSignature) ? $rawSignature : '';
    $canonical = implode("\n", [
        'v2',
        $method,
        $path,
        '',
        $digest,
        $timestamp,
        $nonce,
        $key,
    ]);
    $expected = 'sha256='.hash_hmac('sha256', $canonical, 'synthetic-loopback-hmac-secret');
    return ($_SERVER['REQUEST_METHOD'] ?? '') === $method
        && ($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '') === $key
        && ($_SERVER['HTTP_AUTHORIZATION'] ?? '') === 'Bearer 7|synthetic-loopback-token'
        && ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '') === 'identity'
        && ($_SERVER['HTTP_X_API_SIGNATURE_VERSION'] ?? '') === 'v2'
        && preg_match('/\A[0-9]+\z/', $timestamp) === 1
        && $nonce !== ''
        && hash_equals($expected, $signature);
};

if ($path === '/api/v3/private/exchange/orders/1/receipts') {
    $file = $_FILES['file'] ?? null;
    $temporaryPath = is_array($file) ? ($file['tmp_name'] ?? null) : null;
    if (
        count($_FILES) !== 1
        || $_POST !== []
        || !is_string($temporaryPath)
        || !is_uploaded_file($temporaryPath)
    ) {
        http_response_code(400);

        return;
    }

    $digest = hash_file('sha256', $temporaryPath);
    if ($digest === false || !$validSignature('POST', $path, $digest, 'fixture-receipt-key')) {
        http_response_code(401);

        return;
    }

    header('Content-Type: application/json');
    echo json_encode([
        'state' => 0,
        'message' => 'OK',
        'result' => [
            'filename' => $file['name'],
            'content_type' => $file['type'],
            'size_bytes' => $file['size'],
            'sha256' => $digest,
        ],
        'meta' => [
            'request_id' => 'req-upload-accepted',
            'correlation_id' => 'corr-upload-accepted',
            'timestamp' => '2026-12-05T14:00:00+04:00',
        ],
    ], JSON_THROW_ON_ERROR);

    return;
}

if ($path === '/api/v3/ping' && $locale === 'fr') {
    header('Location: /api/v3/private/ping', true, 302);

    return;
}

if ($path === '/api/v3/ping' && $locale === 'de') {
    sleep(2);
}

$authenticated = false;
if ($path === '/api/v3/private/ping') {
    $authenticated = $validSignature('GET', $path, hash('sha256', ''), '');
}

header('Content-Type: application/json');
if (
    !in_array($path, ['/api/v3/ping', '/api/v3/private/ping'], true)
    || ($path === '/api/v3/private/ping' && !$authenticated)
    || ($path === '/api/v3/ping' && isset($_SERVER['HTTP_AUTHORIZATION']))
    || ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '') !== 'identity'
) {
    http_response_code(401);
    echo json_encode([
        'state' => 1,
        'message' => 'Request authentication failed.',
        'code' => 401,
        'error' => ['code' => 'invalid_test_request', 'type' => 'invalid_test_request'],
        'meta' => [
            'request_id' => 'req-loopback-rejected',
            'correlation_id' => 'corr-loopback-rejected',
            'timestamp' => '2026-12-05T14:00:00+04:00',
        ],
    ], JSON_THROW_ON_ERROR);

    return;
}

if ($locale === 'oversized-length') {
    header('X-Request-Id: req-oversized-length');
    header('Content-Length: 100000');
    flush();
    sleep(2);
    echo str_repeat('x', 100000);

    return;
}

if ($locale === 'oversized-chunked') {
    header('X-Request-Id: req-oversized-chunked');
    header('Transfer-Encoding: chunked');
    echo dechex(4096)."\r\n".str_repeat('x', 4096)."\r\n";
    flush();
    sleep(2);
    echo "0\r\n\r\n";

    return;
}

if (in_array($locale, ['oversized-header-count', 'oversized-header-bytes', 'oversized-header-quick', 'oversized-header-many'], true)) {
    header('X-Request-Id: req-'.$locale);
    header('X-Correlation-Id: '.str_repeat('C', 300));
    if ($locale !== 'oversized-header-bytes') {
        $count = $locale === 'oversized-header-many' ? 4_990 : 300;
        for ($index = 0; $index < $count; $index++) {
            header('X-Count-'.$index.': accepted-size');
        }
    } else {
        for ($index = 0; $index < 100; $index++) {
            header('X-Wide-'.$index.': '.str_repeat('V', 700));
        }
    }

    flush();
    if ($locale !== 'oversized-header-quick') {
        sleep(2);
    }

    return;
}

if ($locale === 'oversized-gzip-length' || $locale === 'compressed-gzip-chunked') {
    // This valid gzip member contains an empty DEFLATE payload and a large
    // filename header. It consumes wire bytes without producing JSON bytes.
    $gzip = "\x1f\x8b\x08\x08\x00\x00\x00\x00\x00\x03"
        .str_repeat('A', 131_072)."\0\x03\x00".str_repeat("\0", 8);

    header('Content-Encoding: gzip');
    header('X-Request-Id: req-'.$locale);
    if ($locale === 'oversized-gzip-length') {
        header('Content-Length: '.strlen($gzip));
    } else {
        header('Transfer-Encoding: chunked');
    }

    flush();
    sleep(2);
    if ($locale === 'oversized-gzip-length') {
        echo $gzip;
    } else {
        echo dechex(strlen($gzip))."\r\n".$gzip."\r\n0\r\n\r\n";
    }

    return;
}

if ($locale === 'identity-encoded') {
    header('Content-Encoding: identity');
}

if ($locale === 'rate-limit') {
    http_response_code(429);
    header('Retry-After: 11');
    echo json_encode([
        'state' => 1,
        'message' => 'Retry later.',
        'code' => 429,
        'error' => ['code' => 'fixture_limit', 'type' => 'fixture_limit', 'details' => null],
        'meta' => [
            'request_id' => 'req-rate-limit',
            'correlation_id' => 'corr-rate-limit',
            'timestamp' => '2026-12-05T14:00:00+04:00',
        ],
    ], JSON_THROW_ON_ERROR);

    return;
}

$body = json_encode([
    'state' => 0,
    'message' => 'OK',
    'result' => [
        'status' => 'ok',
        'site_name' => 'Local Transport',
        'time' => '2026-12-05T14:00:00+04:00',
    ],
    'meta' => [
        'request_id' => 'req-loopback-accepted',
        'correlation_id' => 'corr-loopback-accepted',
        'timestamp' => '2026-12-05T14:00:00+04:00',
    ],
], JSON_THROW_ON_ERROR);

if ($locale === 'truncated-body') {
    // The full JSON value arrives, but the declared entity is still incomplete.
    header('Content-Length: '.(strlen($body) + 64));
    echo $body;

    return;
}

if ($locale === 'chunked-exact' || $locale === 'chunked-one-over') {
    header('X-Request-Id: req-'.$locale);
    header('Transfer-Encoding: chunked');
    $padded = str_pad($body, $locale === 'chunked-exact' ? 65_536 : 65_537, ' ');
    foreach (str_split($padded, 4_096) as $chunk) {
        echo dechex(strlen($chunk))."\r\n".$chunk."\r\n";
        flush();
    }
    if ($locale === 'chunked-one-over') {
        // Keep the connection open so buffering until EOF would time out.
        sleep(2);
    }
    echo "0\r\n\r\n";

    return;
}

echo $body;
