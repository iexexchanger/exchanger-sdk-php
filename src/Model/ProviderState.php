<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Identifies the provider status in effect at the recorded update time.
 *
 * Read the separate confirmation flag before treating the payment as settled.
 *
 * @see PaymentProgress
 */
final readonly class ProviderState extends Record
{
    public string $key;

    public int $value;

    public ?string $updatedAt;

    /**
     * Pairs a provider status key with its integer value from the same update.
     *
     * The updated_at field may be null, allowing a known status to be represented
     * without an update time.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->key = Value::text($raw->key ?? null);
        $this->value = Value::integer($raw->value ?? null);
        $this->updatedAt = Value::nullable($raw, 'updated_at', Value::text(...));
    }
}
