<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Describes the account associated with the current token.
 *
 * Contact details, activity and balance belong to that account and require private
 * handling.
 *
 * @see \IEXExchanger\Sdk\Resources\Account::profile()
 */
final readonly class Client extends Record
{
    public int $id;

    public string $name;

    public string $email;

    public ?PartnerBalance $balance;

    public ClientOrders $orders;

    public ?ApiTokenSummary $apiToken;

    public ?string $phone;

    public ?string $locale;

    public ?bool $isEmailVerified;

    public ?bool $isAccountVerified;

    public ?string $createdAt;

    public ?string $lastActivityAt;

    /**
     * Builds ClientOrders alongside the required account ID, name and email.
     *
     * Optional balance and api_token blocks become PartnerBalance and ApiTokenSummary,
     * preserving null when the response omits either projection.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->name = Value::text($raw->name ?? null);
        $this->email = Value::text($raw->email ?? null);
        $this->balance = isset($raw->balance) ? PartnerBalance::decode($raw->balance) : null;
        $this->orders = ClientOrders::decode($raw->orders ?? null);
        $this->apiToken = isset($raw->api_token) ? ApiTokenSummary::decode($raw->api_token) : null;
        $this->phone = isset($raw->phone) ? Value::text($raw->phone) : null;
        $this->locale = isset($raw->locale) ? Value::text($raw->locale) : null;
        $this->isEmailVerified = isset($raw->is_email_verified) ? Value::flag($raw->is_email_verified) : null;
        $this->isAccountVerified = isset($raw->is_account_verified) ? Value::flag($raw->is_account_verified) : null;
        $this->createdAt = isset($raw->created_at) ? Value::text($raw->created_at) : null;
        $this->lastActivityAt = isset($raw->last_activity_at) ? Value::text($raw->last_activity_at) : null;
    }
}
