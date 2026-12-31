<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Metadata;
use SensitiveParameter;

/**
 * Checks Guzzle response fields before accepting body data and again when an
 * injected handler returns a response. Reconstructed framing includes each
 * repeated name, its value, the separator and line terminators.
 *
 * @internal
 */
final class HeaderBlock
{
    private const int MAX_FIELDS = 256;
    private const int MAX_BYTES = 65_536;

    private int $bytes = 0;
    private int $fields = 0;

    /**
     * @var array<string,list<string>> Fields of the latest response block in wire order.
     */
    private array $values = [];

    /**
     * Associates one response block with a status for diagnostics. The body
     * limit is checked while the response still consists of headers alone.
     *
     * @param int $bodyLimit Maximum acceptable Content-Length in bytes.
     * @param int $status HTTP status from the Guzzle response.
     */
    public function __construct(private readonly int $bodyLimit, private readonly int $status)
    {
    }

    /**
     * Charges each independent PSR header field including its separator and CRLF.
     *
     * Repeated values are charged separately even when the client groups them
     * under a single header name.
     *
     * @param array<array-key, string[]> $headers Fields returned by PSR-7 getHeaders().
     * @return Metadata Validated HTTP fields and trace values before the envelope is read.
     *
     * @throws ProtocolException When the peer exceeds a header or body constraint.
     */
    public function read(#[SensitiveParameter] array $headers): Metadata
    {
        foreach ($headers as $name => $values) {
            foreach ($values === [] ? [''] : $values as $value) {
                $this->charge(strlen((string) $name) + strlen($value) + 4);
                $this->append((string) $name, $value);
            }
        }

        return $this->metadata();
    }

    /**
     * Validates framing before reading the first body byte. Encoded entities
     * are refused even if their compressed length is small. Ambiguous lengths
     * are rejected before comparing a declared size to the configured limit.
     *
     * @return Metadata HTTP-only metadata for the current status and header block.
     *
     * @throws ProtocolException If the encoded entity cannot be handled safely.
     */
    private function metadata(): Metadata
    {
        // Idempotency belongs to the whole operation. Choosing the first
        // of several answers could make a recovered write look like a new one.
        $replay = $this->values['idempotency-replayed'] ?? [];
        if (count($replay) > 1 || ($replay !== [] && !in_array(strtolower($replay[0]), ['true', 'false'], true))) {
            throw new ProtocolException('Ambiguous Idempotency-Replayed header.', $this->trace());
        }

        $meta = new Metadata($this->status, $this->values);
        $lengths = $this->values['content-length'] ?? [];
        if (count($lengths) > 1 || ($lengths !== [] && preg_match('/\A[0-9]+\z/', $lengths[0]) !== 1)) {
            throw new ProtocolException('Invalid Content-Length header.', $meta);
        }
        if ($lengths !== [] && $lengths[0] > $this->bodyLimit) {
            throw new ProtocolException('The API response body exceeds the client size limit.', $meta);
        }
        foreach ($this->values['content-encoding'] ?? [] as $encoding) {
            if (strtolower($encoding) !== 'identity') {
                throw new ProtocolException('The API response uses an unsupported content encoding.', $meta);
            }
        }

        return $meta;
    }

    /**
     * Stores independent header values under a case-insensitive lookup key.
     * Field count is checked before adding the next value to the retained map.
     *
     * @param string $name HTTP field name before case normalization.
     * @param string $value One field value, kept separate from repeated occurrences.
     * @return void
     *
     * @throws ProtocolException When the cumulative field count exceeds the limit.
     */
    private function append(#[SensitiveParameter] string $name, #[SensitiveParameter] string $value): void
    {
        if (++$this->fields > self::MAX_FIELDS) {
            throw new ProtocolException('The API response headers exceed the client size limit.', $this->trace());
        }
        $this->values[strtolower($name)][] = $value;
    }

    /**
     * Debits the reconstructed size of a header line from the budget
     * before copying the field name or value into the retained response.
     *
     * @param int $count Additional header bytes to include in the running total.
     * @return void
     *
     * @throws ProtocolException If the cumulative byte count exceeds the limit.
     */
    private function charge(int $count): void
    {
        $this->bytes += $count;
        if ($this->bytes > self::MAX_BYTES) {
            throw new ProtocolException('The API response headers exceed the client size limit.', $this->trace());
        }
    }

    /**
     * Keeps only bounded trace information after an invalid or excessive header
     * block. The shortened map cannot retain large diagnostic or cookie values.
     *
     * @return Metadata Status plus short trace identifiers and the first retry hint.
     */
    private function trace(): Metadata
    {
        $trace = [];
        foreach (['x-request-id', 'x-correlation-id', 'retry-after'] as $key) {
            $value = $this->values[$key][0] ?? null;
            if ($value !== null && strlen($value) <= 128) {
                $trace[$key] = [$value];
            }
        }

        return new Metadata($this->status, $trace);
    }
}
