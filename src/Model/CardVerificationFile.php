<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Provides the full and preview locations for the primary card image.
 *
 * Keep these links within the authorized review flow.
 *
 * @see CardVerification
 */
final readonly class CardVerificationFile extends Record
{
    public ?string $image;

    public ?string $preview;

    /**
     * Requires both image and preview keys on the primary file record.
     *
     * Either value may explicitly be null, allowing the server to supply one location
     * without implying that the other is identical.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->image = Value::nullable($raw, 'image', Value::text(...));
        $this->preview = Value::nullable($raw, 'preview', Value::text(...));
    }
}
