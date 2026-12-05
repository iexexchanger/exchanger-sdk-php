<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use InvalidArgumentException;
use JsonException;
use SensitiveParameter;
use stdClass;

/**
 * Authenticates incoming notifications with a subscription's webhook secret.
 * Verify the exact HTTP body before decoding it or passing it to business logic.
 */
final readonly class Verifier
{
    private const int MAX_SAFE_INTEGER = 9_007_199_254_740_991;

    private const string UUID_PATTERN = '/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i';

    private const array SIGNED_HEADERS = [
        'x-webhook-event-id',
        'x-webhook-event-type',
        'x-webhook-timestamp',
        'x-webhook-attempt',
        'x-webhook-nonce',
        'x-webhook-signature-version',
        'x-webhook-signature',
    ];

    /**
     * Configures a verifier for one endpoint and a delivery timestamp tolerance.
     *
     * @param string $secret The separate signing secret returned by subscription creation or rotation.
     * @param int $toleranceSeconds Maximum allowed timestamp offset in either direction.
     *
     * @throws InvalidArgumentException If the secret or tolerance cannot be used.
     */
    public function __construct(
        #[SensitiveParameter] private string $secret,
        private int $toleranceSeconds = 300,
    ) {
        if ($secret === '' || $toleranceSeconds < 0 || $toleranceSeconds > self::MAX_SAFE_INTEGER) {
            throw new InvalidArgumentException('The webhook secret or timestamp tolerance is invalid.');
        }
    }

    /**
     * Checks the headers and exact body bytes and returns the verified event.
     * The timestamp window applies to each delivery attempt. Persist the returned
     * event ID in application storage to recognize repeat deliveries.
     *
     * @param array<string, string|null|list<string|null>> $headers HTTP header names are case-insensitive.
     * @param string $rawBody The original request bytes before JSON decoding.
     * @param int|null $nowSeconds Unix seconds from the caller's clock, if provided.
     * @return Notification|null Verified data, or null for an untrusted or malformed delivery.
     */
    public function verify(array $headers, string $rawBody, ?int $nowSeconds = null): ?Notification
    {
        $nowSeconds ??= time();
        $signed = self::signedHeaders($headers);
        if (
            $signed === null || $nowSeconds < 0 || $nowSeconds > self::MAX_SAFE_INTEGER
            || abs($nowSeconds - (int) $signed['x-webhook-timestamp']) > $this->toleranceSeconds
        ) {
            return null;
        }

        $canonical = implode("\n", [
            'webhook-v2',
            $signed['x-webhook-event-id'],
            $signed['x-webhook-event-type'],
            $signed['x-webhook-timestamp'],
            $signed['x-webhook-attempt'],
            $signed['x-webhook-nonce'],
            hash('sha256', $rawBody),
        ]);
        $signature = 'sha256='.hash_hmac('sha256', $canonical, $this->secret);
        if (!hash_equals($signature, $signed['x-webhook-signature'])) {
            return null;
        }

        try {
            $payload = json_decode($rawBody, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return self::notification($payload, $signed['x-webhook-event-id'], $signed['x-webhook-event-type']);
    }

    /**
     * Redacts the endpoint secret when the verifier is written to a debug log.
     *
     * @return array{toleranceSeconds:int}
     */
    public function __debugInfo(): array
    {
        return ['toleranceSeconds' => $this->toleranceSeconds];
    }

    /**
     * Rejects repeated or ambiguous interpretations of the signed header fields.
     *
     * @param array<string, string|null|list<string|null>> $headers
     * @return array{x-webhook-event-id:string, x-webhook-event-type:string, x-webhook-timestamp:string, x-webhook-attempt:string, x-webhook-nonce:string, x-webhook-signature-version:'v2', x-webhook-signature:string}|null
     */
    private static function signedHeaders(array $headers): ?array
    {
        $signed = [];
        foreach ($headers as $name => $values) {
            $name = strtolower($name);
            if (!in_array($name, self::SIGNED_HEADERS, true)) {
                continue;
            }
            if (isset($signed[$name])) {
                return null;
            }
            if (is_array($values)) {
                if (count($values) !== 1) {
                    return null;
                }
                $values = reset($values);
            }
            if (!is_string($values)) {
                return null;
            }
            $signed[$name] = trim($values, " \t");
        }

        if (
            !isset(
                $signed['x-webhook-event-id'],
                $signed['x-webhook-event-type'],
                $signed['x-webhook-timestamp'],
                $signed['x-webhook-attempt'],
                $signed['x-webhook-nonce'],
                $signed['x-webhook-signature'],
            ) || ($signed['x-webhook-signature-version'] ?? null) !== 'v2'
        ) {
            return null;
        }

        if (
            preg_match(self::UUID_PATTERN, $signed['x-webhook-event-id']) !== 1
            || preg_match(self::UUID_PATTERN, $signed['x-webhook-nonce']) !== 1
            || preg_match('/\A[!-~]+\z/', $signed['x-webhook-event-type']) !== 1
            || str_contains($signed['x-webhook-event-type'], ',')
            || !self::positiveNumber($signed['x-webhook-timestamp'])
            || !self::positiveNumber($signed['x-webhook-attempt'])
            || preg_match('/\Asha256=[0-9a-f]{64}\z/', $signed['x-webhook-signature']) !== 1
        ) {
            return null;
        }

        return $signed;
    }

    /**
     * Checks canonical decimal values within the safe JSON integer range.
     *
     * @param string $value
     * @return bool
     */
    private static function positiveNumber(string $value): bool
    {
        return preg_match('/\A[1-9][0-9]{0,15}\z/', $value) === 1 && (int) $value <= self::MAX_SAFE_INTEGER;
    }

    /**
     * Validates the envelope and matches its ID and type to the signed headers.
     *
     * @param mixed $payload
     * @param string $id
     * @param string $type
     * @return Notification|null
     */
    private static function notification(mixed $payload, string $id, string $type): ?Notification
    {
        if (
            !$payload instanceof stdClass || ($payload->id ?? null) !== $id
            || ($payload->type ?? null) !== $type
            || !is_string($payload->created_at ?? null) || !self::isDateTime($payload->created_at)
            || !is_string($payload->request_id ?? null) || !is_string($payload->correlation_id ?? null)
            || ($payload->payload_version ?? null) !== 'v2'
            || (property_exists($payload, 'test') && $payload->test !== true)
            || (property_exists($payload, 'sample_of') && !is_string($payload->sample_of))
        ) {
            return null;
        }

        $data = self::compactData($payload->data ?? null);
        if ($data === null) {
            return null;
        }

        return new Notification(
            $id,
            $type,
            $payload->created_at,
            $payload->request_id,
            $payload->correlation_id,
            'v2',
            $data,
            ($payload->test ?? null) === true ? true : null,
            is_string($payload->sample_of ?? null) ? $payload->sample_of : null,
        );
    }

    /**
     * Checks the calendar date and RFC 3339 time zone used in v2 notifications.
     *
     * @param string $value
     * @return bool
     */
    private static function isDateTime(string $value): bool
    {
        $pattern = '/\A(\d{4})-(\d{2})-(\d{2})[Tt](?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d+)?'
            .'(?:[Zz]|[+-](?:[01]\d|2[0-3]):[0-5]\d)\z/';

        return preg_match($pattern, $value, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    /**
     * Validates the closed v2 resource reference and optional status fields.
     *
     * @param mixed $data
     * @return NotificationData|null
     */
    private static function compactData(mixed $data): ?NotificationData
    {
        if (
            !$data instanceof stdClass
            || array_diff(array_keys(get_object_vars($data)), ['resource', 'from_status', 'to_status']) !== []
        ) {
            return null;
        }

        $resource = $data->resource ?? null;
        if (
            !$resource instanceof stdClass || count(get_object_vars($resource)) !== 2
            || !property_exists($resource, 'type') || !property_exists($resource, 'id')
            || ($resource->type !== null && !is_string($resource->type))
            || ($resource->id !== null && !is_string($resource->id))
        ) {
            return null;
        }

        $from = self::statusNumber($data->from_status ?? null);
        $to = self::statusNumber($data->to_status ?? null);
        if (
            ($from === null && property_exists($data, 'from_status'))
            || ($to === null && property_exists($data, 'to_status'))
        ) {
            return null;
        }

        return new NotificationData(new ResourceReference($resource->type, $resource->id), $from, $to);
    }

    /**
     * Accepts integral JSON numbers within the interoperable integer range.
     *
     * @param mixed $value
     * @return int|null
     */
    private static function statusNumber(mixed $value): ?int
    {
        if ((!is_int($value) && !is_float($value)) || abs($value) > self::MAX_SAFE_INTEGER || floor($value) !== (float) $value) {
            return null;
        }

        return (int) $value;
    }
}
