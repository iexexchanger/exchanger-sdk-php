<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Defines the active referral tier, accrual threshold and rate.
 *
 * The server determines which exchanges qualify for a reward.
 *
 * @see PartnerAccount
 */
final readonly class PartnerProgram extends Record
{
    public int $id;

    public ?string $name;

    public ?string $title;

    public ?string $description;

    public float $percent;

    public string $minimumAccrual;

    /**
     * Reads the program's numeric percent alongside minimum_accrual expressed as text.
     *
     * The name, title and description keys accept null so unavailable display text does
     * not obscure the calculation terms.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->id = Value::integer($raw->id ?? null);
        $this->name = Value::nullable($raw, 'name', Value::text(...));
        $this->title = Value::nullable($raw, 'title', Value::text(...));
        $this->description = Value::nullable($raw, 'description', Value::text(...));
        $this->percent = Value::number($raw->percent ?? null);
        $this->minimumAccrual = Value::text($raw->minimum_accrual ?? null);
    }
}
