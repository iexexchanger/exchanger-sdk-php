<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Webhooks;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Json;
use IEXExchanger\Sdk\Internal\Timestamp;
use IEXExchanger\Sdk\Internal\WebhookNumbers;
use LogicException;
use SensitiveParameter;
use SensitiveParameterValue;
use stdClass;

/**
 * Verifies an incoming HTTP delivery before the application processes its event.
 *
 * Use the secret issued for the receiving subscription. The account's API
 * credentials are used for outbound calls and play no part in this check.
 * A receiver can construct this verifier directly or obtain it from
 * $client->notifications->verifier($secret).
 *
 * Read the request body once, before any middleware decodes or rewrites JSON.
 * Preserve multiple values of the same header so conflicting identities can
 * be rejected. Verification performs no I/O and retains no delivery history.
 * Commit the event ID together with the resulting business action to handle
 * a retry that arrives after the first acknowledgement was lost.
 *
 * @see Notification
 * @see \IEXExchanger\Sdk\Resources\Notifications::verifier()
 */
final readonly class Verifier
{
    public const int DEFAULT_MAX_BODY_BYTES = 1_048_576;
    public const int DEFAULT_MAX_HEADER_FIELDS = 128;
    public const int DEFAULT_MAX_HEADER_BYTES = 65_536;
    public const int DEFAULT_MAX_EVENT_TYPE_BYTES = 128;

    private const string UUID = '/\A[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}\z/i';

    private SensitiveParameterValue $secret;

    /**
     * Configures the acceptance window and size limits of one subscription.
     *
     * Apply an independent body limit in the HTTP server as well. The verifier
     * receives a string, so the HTTP layer has already read those bytes by the
     * time verify() can reject an oversized notification.
     *
     * @param string $secret Exact signing key issued on creation or rotation.
     * @param int $toleranceSeconds Maximum clock difference in either direction.
     * @param int $maxBodyBytes Largest raw JSON document accepted for hashing.
     * @param int $maxHeaderFields Field count after expanding repeated values.
     * @param int $maxHeaderBytes Aggregate budget including framing characters.
     * @param int $maxEventTypeBytes Upper bound on the event name in the signed tuple.
     *
     * @throws InputException If any limit or the secret is invalid.
     */
    public function __construct(
        #[SensitiveParameter] string $secret,
        private int $toleranceSeconds = 300,
        private int $maxBodyBytes = self::DEFAULT_MAX_BODY_BYTES,
        private int $maxHeaderFields = self::DEFAULT_MAX_HEADER_FIELDS,
        private int $maxHeaderBytes = self::DEFAULT_MAX_HEADER_BYTES,
        private int $maxEventTypeBytes = self::DEFAULT_MAX_EVENT_TYPE_BYTES,
    ) {
        $limits = [$toleranceSeconds, $maxBodyBytes, $maxHeaderFields, $maxHeaderBytes, $maxEventTypeBytes];
        if (trim($secret) === '' || min($limits) < 1) {
            throw new InputException('Webhook verification requires a secret and positive limits.');
        }
        $this->secret = new SensitiveParameterValue($secret);
    }

    /**
     * Checks the original request and returns a notification only after the
     * signed event identity agrees with the identity inside the JSON body.
     *
     * A null result means the handler must ignore the delivery. Rejections
     * deliberately share one outcome so an HTTP response never needs to
     * reveal whether the signature, timestamp or payload was at fault.
     *
     * @param array<array-key, mixed> $headers Header names mapped to strings or lists of values.
     * @param string $body Unmodified request bytes, including any trailing newline.
     * @param int|null $now Trusted Unix time for deterministic tests. Defaults to the system clock.
     * @return Notification|null Verified event and attempt metadata, or null on rejection.
     */
    public function verify(
        #[SensitiveParameter] array $headers,
        #[SensitiveParameter] string $body,
        ?int $now = null,
    ): ?Notification {
        if (strlen($body) > $this->maxBodyBytes) {
            return null;
        }

        $signed = $this->fields($headers);
        if (!$this->authenticates($signed, $body, $now ?? time())) {
            return null;
        }

        return $this->notification($signed, $body);
    }

    /**
     * Reconstructs the v2 signing input from the unique delivery headers.
     *
     * The timestamp, attempt and nonce identify this delivery attempt. Only
     * the original body contributes to the digest, so equivalent JSON with a
     * different property order or whitespace produces a different signature.
     *
     * @param array<string, string> $signed Normalized X-Webhook header suffixes.
     * @param string $body Exact body received on the wire.
     * @param int $now Reference clock for checking the delivery window.
     * @return bool Whether the headers and signature authenticate these bytes.
     */
    private function authenticates(
        #[SensitiveParameter] array $signed,
        #[SensitiveParameter] string $body,
        int $now,
    ): bool {
        $id = $signed['event-id'] ?? '';
        $type = $signed['event-type'] ?? '';
        $timestamp = $signed['timestamp'] ?? '';
        $attempt = $signed['attempt'] ?? '';
        $nonce = $signed['nonce'] ?? '';
        $signature = $signed['signature'] ?? '';
        if (
            ($signed['signature-version'] ?? '') !== 'v2'
            || strlen($type) > $this->maxEventTypeBytes
            || preg_match('/\A[A-Za-z0-9._:-]+\z/', $type) !== 1
            || preg_match(self::UUID, $id) !== 1
            || preg_match(self::UUID, $nonce) !== 1
            || !self::positiveInteger($timestamp)
            || !self::positiveInteger($attempt)
            || abs($now - (int) $timestamp) > $this->toleranceSeconds
            || preg_match('/\Asha256=[0-9a-f]{64}\z/', $signature) !== 1
        ) {
            return false;
        }

        $canonical = implode("\n", [
            'webhook-v2',
            $id,
            $type,
            $timestamp,
            $attempt,
            $nonce,
            hash('sha256', $body),
        ]);
        /** @var string $secret */
        $secret = $this->secret->getValue();
        $expected = 'sha256='.hash_hmac('sha256', $canonical, $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Restricts signed counters to the decimal form shared by v2 receivers.
     * The exact digits participate in authentication before conversion to int.
     *
     * @param string $value Timestamp or delivery attempt from a single header.
     * @return bool Whether every receiver can represent this positive integer exactly.
     */
    private static function positiveInteger(string $value): bool
    {
        return preg_match('/\A[1-9][0-9]{0,15}\z/', $value) === 1
            && (int) $value <= 9_007_199_254_740_991
            && (string) (int) $value === $value;
    }

    /**
     * Decodes only authenticated input and checks that the event in the body
     * is the one announced by the sender in the signed headers.
     *
     * Numeric status codes must survive decoding without floating-point
     * rounding. Keep the exact original bytes on the resulting notification
     * so a consumer can read extension fields without re-encoding the event.
     *
     * @param array<string, string> $signed Header fields accepted by authenticates().
     * @param string $body Signed JSON bytes within the configured size limit.
     * @return Notification|null Parsed event or null for an invalid v2 payload.
     */
    private function notification(
        #[SensitiveParameter] array $signed,
        #[SensitiveParameter] string $body,
    ): ?Notification {
        if (!Json::withinTokens($body, 100_000, $fieldCount) || !json_validate($body, 64)) {
            return null;
        }

        $event = json_decode(WebhookNumbers::normalize($body), false, 64);
        if (
            !$event instanceof stdClass
            || Json::fieldCount($event) !== $fieldCount
            || ($event->id ?? null) !== $signed['event-id']
            || ($event->type ?? null) !== $signed['event-type']
            || ($event->payload_version ?? null) !== 'v2'
            || !is_string($event->created_at ?? null)
            || !Timestamp::valid($event->created_at)
            || !is_string($event->request_id ?? null)
            || !is_string($event->correlation_id ?? null)
            || !($event->data ?? null) instanceof stdClass
            || (property_exists($event, 'test') && $event->test !== true)
            || (property_exists($event, 'sample_of') && !is_string($event->sample_of))
        ) {
            return null;
        }

        $data = $this->payload($event->data);
        if ($data === null) {
            return null;
        }

        return new Notification(
            id: $signed['event-id'],
            type: $signed['event-type'],
            createdAt: $event->created_at,
            requestId: $event->request_id,
            correlationId: $event->correlation_id,
            data: $data,
            test: ($event->test ?? false) === true,
            sampleOf: is_string($event->sample_of ?? null) ? $event->sample_of : null,
            attempt: (int) $signed['attempt'],
            timestamp: (int) $signed['timestamp'],
            nonce: $signed['nonce'],
            raw: $body,
        );
    }

    /**
     * Rejects duplicate signed fields even if they have different casing. Every
     * unrelated field and every repeated value consumes the same finite budget.
     *
     * @param array<array-key, mixed> $headers Original case-preserving HTTP map.
     * @return array<string, string> Lowercase suffixes, or an empty map when any field is invalid.
     */
    private function fields(#[SensitiveParameter] array $headers): array
    {
        if (count($headers) > $this->maxHeaderFields) {
            return [];
        }
        $signed = [];
        $fields = $this->maxHeaderFields;
        $bytes = $this->maxHeaderBytes;
        foreach ($headers as $name => $values) {
            $name = (string) $name;
            if (strlen($name) > 256) {
                return [];
            }
            $name = strtolower($name);
            $values = is_array($values) ? $values : [$values];
            $fields -= count($values);
            if ($fields < 0 || $values === []) {
                return [];
            }
            foreach ($values as $value) {
                if (!is_string($value) || strlen($value) > 8_192) {
                    return [];
                }
                $bytes -= strlen($name) + strlen($value) + 4;
                if ($bytes < 0) {
                    return [];
                }
                if (str_starts_with($name, 'x-webhook-')) {
                    $key = substr($name, 10);
                    if (isset($signed[$key])) {
                        return [];
                    }
                    $signed[$key] = $value;
                }
            }
        }

        return $signed;
    }

    /**
     * Requires both nullable resource fields and checks optional status numbers
     * separately so an explicit null cannot masquerade as an omitted status.
     *
     * A notification may refer to a resource that has no order lifecycle.
     * In that case both status keys can be absent and the reference remains
     * useful for choosing the handler.
     *
     * @param stdClass $data The data object from the verified envelope.
     * @return EventData|null Parsed reference and transition, or null for an invalid shape.
     */
    private function payload(#[SensitiveParameter] stdClass $data): ?EventData
    {
        // The outer envelope is extensible. Both nested objects have a
        // closed schema so the receiver never accepts a different event shape.
        foreach (array_keys(get_object_vars($data)) as $name) {
            if (!in_array($name, ['resource', 'from_status', 'to_status'], true)) {
                return null;
            }
        }

        $resource = $data->resource ?? null;
        if (!$resource instanceof stdClass || count(get_object_vars($resource)) !== 2) {
            return null;
        }
        if (!property_exists($resource, 'type') || !property_exists($resource, 'id')) {
            return null;
        }
        $type = $resource->type;
        $id = $resource->id;
        if (($type !== null && !is_string($type)) || ($id !== null && !is_string($id))) {
            return null;
        }
        $from = $data->from_status ?? null;
        $to = $data->to_status ?? null;
        if ((property_exists($data, 'from_status') && !is_int($from))
            || (property_exists($data, 'to_status') && !is_int($to))) {
            return null;
        }

        return new EventData(
            new ResourceReference($type, $id),
            is_int($from) ? $from : null,
            is_int($to) ? $to : null,
        );
    }

    /**
     * Stops queues and caches from capturing a reusable subscription key.
     * Construct a verifier at the receiver from the current secret instead.
     *
     * @return never
     *
     * @throws LogicException Whenever PHP attempts to serialize this verifier.
     */
    public function __serialize(): never
    {
        throw new LogicException('Secrets cannot be serialized.');
    }
}
