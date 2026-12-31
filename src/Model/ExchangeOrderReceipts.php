<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Lists stored proofs of payment in after-ID order.
 *
 * Continue with the supplied next ID and stop once it is absent.
 *
 * @see \IEXExchanger\Sdk\Resources\Payments::receipts()
 */
final readonly class ExchangeOrderReceipts extends Record
{
    /**
     * @var list<ExchangeOrderReceipt>
     */
    public array $receipts;

    public ?int $nextAfterId;

    /**
     * Decodes up to 100 receipt entries and validates each through ExchangeOrderReceipt.
     *
     * IDs must advance in ascending order. An explicit continuation must identify
     * the final visible receipt so the next window neither repeats nor skips records.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->receipts = Value::items($raw->receipts ?? null, ExchangeOrderReceipt::decode(...), 100);
        $this->nextAfterId = Value::nullable($raw, 'next_after_id', Value::integer(...));

        $lastId = null;
        foreach ($this->receipts as $receipt) {
            if ($receipt->id <= ($lastId ?? 0)) {
                throw new ProtocolException('Receipt identifiers must increase within a page.');
            }
            $lastId = $receipt->id;
        }
        if ($this->nextAfterId !== null && $this->nextAfterId !== $lastId) {
            throw new ProtocolException('Invalid receipt continuation.');
        }
    }
}
