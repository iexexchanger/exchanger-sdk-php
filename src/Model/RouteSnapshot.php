<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Preserves the route revision, signature and expiry used during pricing.
 *
 * Send the complete snapshot back with the order and request another quote after
 * expiry.
 *
 * @see ExchangeOrderPreflight
 * @see ExchangeRouteDetail
 * @see OperationContract
 * @see Pricing
 */
final readonly class RouteSnapshot extends Record
{
    private string $frozen;

    public string $version;

    public int $routeId;

    public string $hash;

    public ?string $formRevision;

    public string $expirySignature;

    public string $generatedAt;

    public string $expiresAt;

    public ?stdClass $fingerprint;

    /**
     * Freezes a JSON copy of the complete snapshot with zero fractions preserved for
     * later submission.
     *
     * The expiry proof and any supplied form revision must each contain 64 lowercase
     * hexadecimal characters. The server verifies the proof when the order is checked.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->version = Value::text($raw->version ?? null);
        $this->routeId = Value::integer($raw->route_id ?? null);
        $this->hash = Value::text($raw->hash ?? null);
        $this->formRevision = property_exists($raw, 'form_revision') ? Value::text($raw->form_revision) : null;
        $this->expirySignature = Value::text($raw->expiry_signature ?? null);
        $this->generatedAt = Value::text($raw->generated_at ?? null);
        $this->expiresAt = Value::text($raw->expires_at ?? null);
        $this->fingerprint = isset($raw->fingerprint) ? Value::object($raw->fingerprint) : null;
        if ($this->formRevision !== null && preg_match('/\A[a-f0-9]{64}\z/D', $this->formRevision) !== 1) {
            throw new ProtocolException('Malformed route form revision.');
        }
        if (preg_match('/\A[a-f0-9]{64}\z/D', $this->expirySignature) !== 1) {
            throw new ProtocolException('Malformed route expiry signature.');
        }
        $encoded = json_encode($raw, JSON_PRESERVE_ZERO_FRACTION);
        if ($encoded === false) {
            throw new ProtocolException('The route snapshot cannot be forwarded without losing data.');
        }
        $this->frozen = $encoded;
    }

    /**
     * Returns an independent copy of every server field for an order request.
     * Changes to a diagnostic view cannot affect the frozen snapshot.
     *
     * @return stdClass A fresh copy that includes unknown fields covered by the snapshot.
     */
    public function payload(): stdClass
    {
        return Value::object(json_decode($this->frozen, flags: JSON_THROW_ON_ERROR));
    }
}
