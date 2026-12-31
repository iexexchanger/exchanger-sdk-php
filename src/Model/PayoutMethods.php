<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Lists destinations available for partner withdrawals.
 *
 * Check the account's payout eligibility as well as each wallet format.
 *
 * @see \IEXExchanger\Sdk\Resources\Payouts::methods()
 */
final readonly class PayoutMethods extends Record
{
    public PayoutMethodsBalance $balance;

    public bool $confirmationRequired;

    /**
     * @var list<PartnerPayoutMethod>
     */
    public array $methods;

    /**
     * Attaches the balance and confirmation policy to the complete list of withdrawal
     * destinations.
     *
     * Every methods entry must decode as a PartnerPayoutMethod before its wallet rules
     * can be used.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->balance = PayoutMethodsBalance::decode($raw->balance ?? null);
        $this->confirmationRequired = Value::flag($raw->confirmation_required ?? null);
        $this->methods = Value::items($raw->methods ?? null, PartnerPayoutMethod::decode(...));
    }
}
