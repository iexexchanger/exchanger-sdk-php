<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Webhooks;

use IEXExchanger\Sdk\Internal\SensitiveString;
use InvalidArgumentException;
use JsonException;
use SensitiveParameter;
use stdClass;

/**
 * Authenticates incoming notifications with a subscription's webhook secret.
 * Verify the exact HTTP body before decoding it or passing it to business logic.
 * Header and body budgets must also be enforced at the receiving HTTP edge.
 */
final readonly class Verifier
{
    private SensitiveString $secret;

    public const int DEFAULT_MAX_BODY_BYTES = 1_048_576;

    public const int DEFAULT_MAX_HEADER_FIELDS = 256;

    public const int DEFAULT_MAX_HEADER_BYTES = 65_536;

    public const int DEFAULT_MAX_EVENT_TYPE_BYTES = 128;

    private const int MAX_HEADER_NAME_BYTES = 256;

    private const int MAX_HEADER_VALUE_BYTES = 8_192;

    private const int MAX_SAFE_INTEGER = 9_007_199_254_740_991;

    private const string UUID_PATTERN = '/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i';

    private const string JSON_TOKEN_PATTERN = '/"(?:\\\\.|[^"\\\\])*"|-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?(?:[eE][+-]?[0-9]+)?/';

    private const string JSON_NUMBER_PATTERN = '/\A(-?)(0|[1-9][0-9]*)(?:\.([0-9]+))?(?:[eE]([+-]?[0-9]+))?\z/';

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
     * @param int $maxBodyBytes Maximum accepted raw delivery size before authentication or JSON decoding.
     * @param int $maxHeaderFields Maximum number of header fields, including repeated and unrelated values.
     * @param int $maxHeaderBytes Maximum aggregate header bytes, including names and framing.
     * @param int $maxEventTypeBytes Maximum signed event-type bytes before signature work.
     *
     * @throws InvalidArgumentException If the secret, tolerance, or input limits cannot be used.
     */
    public function __construct(
        #[SensitiveParameter] string $secret,
        private int $toleranceSeconds = 300,
        private int $maxBodyBytes = self::DEFAULT_MAX_BODY_BYTES,
        private int $maxHeaderFields = self::DEFAULT_MAX_HEADER_FIELDS,
        private int $maxHeaderBytes = self::DEFAULT_MAX_HEADER_BYTES,
        private int $maxEventTypeBytes = self::DEFAULT_MAX_EVENT_TYPE_BYTES,
    ) {
        if (
            $secret === '' || $toleranceSeconds < 0 || $toleranceSeconds > self::MAX_SAFE_INTEGER
            || $maxBodyBytes < 1 || $maxHeaderFields < 1 || $maxHeaderBytes < 1
            || $maxEventTypeBytes < 1 || $maxEventTypeBytes > self::MAX_HEADER_VALUE_BYTES
        ) {
            throw new InvalidArgumentException('The webhook secret, timestamp tolerance, or input size limits are invalid.');
        }

        $this->secret = new SensitiveString($secret);
    }

    /**
     * Checks the headers and exact body bytes and returns the verified event.
     * The timestamp window applies to each delivery attempt. Persist the returned
     * event ID in application storage to recognize repeat deliveries.
     *
     * @param array<array-key, mixed> $headers HTTP header values must be strings, nulls, or lists thereof. Numeric names are ignored for authentication.
     * @param string $rawBody The original request bytes before JSON decoding. Bound the ingress read to this verifier's limit.
     * @param int|null $nowSeconds Unix seconds from the caller's clock, if provided.
     * @return Notification|null Verified data, or null for an untrusted or malformed delivery.
     */
    public function verify(#[SensitiveParameter] array $headers, #[SensitiveParameter] string $rawBody, ?int $nowSeconds = null): ?Notification
    {
        // Both limits precede key normalization, the body digest, and JSON.
        if (
            strlen($rawBody) > $this->maxBodyBytes
            || count($headers) > $this->maxHeaderFields
            || !$this->headersWithinLimit($headers)
        ) {
            return null;
        }

        $nowSeconds ??= time();
        $signed = $this->signedHeaders($headers);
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
        $signature = 'sha256='.hash_hmac('sha256', $canonical, $this->secret->reveal());
        if (!hash_equals($signature, $signed['x-webhook-signature'])) {
            return null;
        }

        try {
            $payload = json_decode($rawBody, false, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
            $numberJson = preg_replace_callback(
                self::JSON_TOKEN_PATTERN,
                static fn (array $matches): string => str_starts_with($matches[0], '"') ? $matches[0] : '"'.$matches[0].'"',
                $rawBody,
            );
            if ($numberJson === null) {
                return null;
            }

            // Decoding quoted numeric lexemes retains the precision lost by PHP's JSON float conversion.
            $numberPayload = json_decode($numberJson, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return self::notification($payload, $numberPayload, $signed['x-webhook-event-id'], $signed['x-webhook-event-type']);
    }

    /**
     * Redacts the endpoint secret when the verifier is written to a debug log.
     *
     * @return array{toleranceSeconds:int, maxBodyBytes:int, maxHeaderFields:int, maxHeaderBytes:int, maxEventTypeBytes:int}
     */
    public function __debugInfo(): array
    {
        return [
            'toleranceSeconds' => $this->toleranceSeconds,
            'maxBodyBytes' => $this->maxBodyBytes,
            'maxHeaderFields' => $this->maxHeaderFields,
            'maxHeaderBytes' => $this->maxHeaderBytes,
            'maxEventTypeBytes' => $this->maxEventTypeBytes,
        ];
    }

    /**
     * Bounds every supplied header before signed-field lookup copies its key.
     *
     * Numeric names remain ignored for authentication, but still consume the
     * input budget. Multi-value lists are counted before iterating them.
     *
     * @param array<array-key, mixed> $headers
     * @return bool
     */
    private function headersWithinLimit(#[SensitiveParameter] array $headers): bool
    {
        $fields = 0;
        $bytes = 0;

        foreach ($headers as $name => $values) {
            $nameBytes = strlen((string) $name);
            if ($nameBytes > self::MAX_HEADER_NAME_BYTES) {
                return false;
            }

            $valueList = is_array($values) ? $values : [$values];
            $valueCount = count($valueList);
            if ($valueCount > $this->maxHeaderFields - $fields) {
                return false;
            }

            if ($valueCount === 0) {
                $fields++;
                $fieldBytes = $nameBytes + 4;
                if ($fields > $this->maxHeaderFields || $fieldBytes > $this->maxHeaderBytes - $bytes) {
                    return false;
                }

                $bytes += $fieldBytes;

                continue;
            }

            foreach ($valueList as $value) {
                if ($value !== null && !is_string($value)) {
                    return false;
                }

                $valueBytes = $value === null ? 0 : strlen($value);
                $fieldBytes = $nameBytes + $valueBytes + 4;
                if ($valueBytes > self::MAX_HEADER_VALUE_BYTES || $fieldBytes > $this->maxHeaderBytes - $bytes) {
                    return false;
                }

                $fields++;
                $bytes += $fieldBytes;
            }
        }

        return true;
    }

    /**
     * Rejects repeated or ambiguous interpretations of the signed header fields.
     *
     * @param array<array-key, mixed> $headers
     * @return array{x-webhook-event-id:string, x-webhook-event-type:string, x-webhook-timestamp:string, x-webhook-attempt:string, x-webhook-nonce:string, x-webhook-signature-version:'v2', x-webhook-signature:string}|null
     */
    private function signedHeaders(#[SensitiveParameter] array $headers): ?array
    {
        $signed = [];
        foreach ($headers as $name => $values) {
            if (!is_string($name)) {
                continue;
            }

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
            strlen($signed['x-webhook-event-type']) > $this->maxEventTypeBytes
            || preg_match(self::UUID_PATTERN, $signed['x-webhook-event-id']) !== 1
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
     * @param mixed $numberPayload The same JSON structure with numeric tokens retained as text.
     * @param string $id
     * @param string $type
     * @return Notification|null
     */
    private static function notification(mixed $payload, mixed $numberPayload, string $id, string $type): ?Notification
    {
        if (
            !$payload instanceof stdClass || ($payload->id ?? null) !== $id
            || !$numberPayload instanceof stdClass
            || ($payload->type ?? null) !== $type
            || !is_string($payload->created_at ?? null) || !self::isDateTime($payload->created_at)
            || !is_string($payload->request_id ?? null) || !is_string($payload->correlation_id ?? null)
            || ($payload->payload_version ?? null) !== 'v2'
            || (property_exists($payload, 'test') && $payload->test !== true)
            || (property_exists($payload, 'sample_of') && !is_string($payload->sample_of))
        ) {
            return null;
        }

        $data = self::compactData($payload->data ?? null, $numberPayload->data ?? null);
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
     * @param mixed $numberData The same object with its JSON number tokens retained as text.
     * @return NotificationData|null
     */
    private static function compactData(mixed $data, mixed $numberData): ?NotificationData
    {
        if (
            !$data instanceof stdClass
            || !$numberData instanceof stdClass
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

        $from = self::statusNumber($data->from_status ?? null, $numberData->from_status ?? null);
        $to = self::statusNumber($data->to_status ?? null, $numberData->to_status ?? null);
        if (
            ($from === null && property_exists($data, 'from_status'))
            || ($to === null && property_exists($data, 'to_status'))
        ) {
            return null;
        }

        return new NotificationData(new ResourceReference($resource->type, $resource->id), $from, $to);
    }

    /**
     * Converts an exact JSON number token to an integer within the interoperable range.
     * Decimal and exponent notation remain valid when their mathematical value is integral.
     *
     * @param mixed $value
     * @param mixed $lexeme
     * @return int|null
     */
    private static function statusNumber(mixed $value, mixed $lexeme): ?int
    {
        if ((!is_int($value) && !is_float($value)) || !is_string($lexeme)) {
            return null;
        }

        if (preg_match(self::JSON_NUMBER_PATTERN, $lexeme, $parts) !== 1) {
            return null;
        }

        $fraction = $parts[3] ?? '';
        $coefficient = ltrim($parts[2].$fraction, '0');
        if ($coefficient === '') {
            return 0;
        }

        $exponentText = $parts[4] ?? '0';
        $exponentDigits = ltrim($exponentText, '+-0');
        $exponentDigits = $exponentDigits === '' ? '0' : $exponentDigits;
        $maxRelevantExponent = (string) (strlen($parts[2]) + strlen($fraction) + 16);
        if (
            strlen($exponentDigits) > strlen($maxRelevantExponent)
            || (strlen($exponentDigits) === strlen($maxRelevantExponent) && strcmp($exponentDigits, $maxRelevantExponent) > 0)
        ) {
            return null;
        }

        $exponent = (int) $exponentDigits;
        if (str_starts_with($exponentText, '-')) {
            $exponent = -$exponent;
        }

        $scale = strlen($fraction) - $exponent;
        $integerLength = strlen($coefficient) - $scale;
        if ($integerLength < 1 || $integerLength > 16) {
            return null;
        }

        if ($scale > 0) {
            $trailingZeros = strlen($coefficient) - strlen(rtrim($coefficient, '0'));
            if ($trailingZeros < $scale) {
                return null;
            }

            $integerText = substr($coefficient, 0, $integerLength);
        } else {
            $integerText = $coefficient.str_repeat('0', -$scale);
        }

        $maximum = (string) self::MAX_SAFE_INTEGER;
        if (strlen($integerText) === strlen($maximum) && strcmp($integerText, $maximum) > 0) {
            return null;
        }

        return (int) ($parts[1].$integerText);
    }
}
