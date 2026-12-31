<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use SensitiveParameterValue;
use stdClass;

/**
 * Supplies the new signing key when a destination is created or rotated.
 *
 * Store secret() with the endpoint ID before discarding this response. A
 * subsequent lookup returns only a fingerprint. The original response body
 * contains the key and must stay out of application logs.
 *
 * @see \IEXExchanger\Sdk\Resources\Subscriptions::rotateSecret()
 * @see \IEXExchanger\Sdk\Resources\Subscriptions::subscribe()
 */
final readonly class SubscriptionSecret extends WebhookEndpoint
{
    private SensitiveParameterValue $signingKey;

    /**
     * Reveals the one-time signing secret for placement in a secure store.
     * The ordinary endpoint representation deliberately excludes this value.
     *
     * @return string Destination secret to provision on the receiving server.
     */
    public function secret(): string
    {
        return Value::text($this->signingKey->getValue());
    }

    /**
     * Passes only the public endpoint fields to the common decoder. A copy keeps
     * the original envelope intact for callers that explicitly request its bytes.
     *
     * A missing or empty key makes this provisioning response unusable even if
     * the rest of the destination was decoded successfully.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        $endpoint = clone $raw;
        unset($endpoint->secret);
        parent::__construct($endpoint);

        $secret = Value::text($raw->secret ?? null);
        if ($secret === '') {
            throw new ProtocolException('Missing webhook signing secret.');
        }
        $this->signingKey = new SensitiveParameterValue($secret);
    }
}
