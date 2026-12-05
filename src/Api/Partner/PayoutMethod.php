<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Describes the destination currency, wallet constraints, decimal precision, and fees.
 */
final readonly class PayoutMethod
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param int $currencyId
     * @param string $payment
     * @param string $code
     * @param string $designation
     * @param int $precision
     * @param PayoutWalletRules $wallet
     * @param PayoutFees $fees
     */
    public function __construct(
        public int $currencyId,
        public string $payment,
        public string $code,
        public string $designation,
        public int $precision,
        public PayoutWalletRules $wallet,
        public PayoutFees $fees,
    ) {
    }

    /**
     * Decodes the result without interpreting server-owned identifiers or presentation values.
     *
     * @internal
     *
     * @param mixed $value
     * @param ResponseMetadata $metadata
     * @return self
     */
    public static function fromPayload(mixed $value, ResponseMetadata $metadata): self
    {
        $payload = Payload::read($value, $metadata);

        return new self(
            currencyId: $payload->integer('currency_id'),
            payment: $payload->string('payment'),
            code: $payload->string('code'),
            designation: $payload->string('designation'),
            precision: $payload->integer('precision'),
            wallet: PayoutWalletRules::fromPayload($payload->value('wallet'), $metadata),
            fees: PayoutFees::fromPayload($payload->value('fees'), $metadata),
        );
    }
}
