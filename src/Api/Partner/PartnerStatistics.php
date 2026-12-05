<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Api\Partner;

use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Internal\Http\Payload;

/**
 * Combines the current balance with the server-defined statistics for the referral program.
 */
final readonly class PartnerStatistics
{
    /**
     * Stores the typed values returned by the API.
     *
     * @param PartnerBalance $balance
     * @param PartnerStatisticsSummary $statistics
     */
    public function __construct(
        public PartnerBalance $balance,
        public PartnerStatisticsSummary $statistics,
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
            balance: PartnerBalance::fromPayload($payload->value('balance'), $metadata),
            statistics: PartnerStatisticsSummary::fromPayload($payload->value('statistics'), $metadata),
        );
    }
}
