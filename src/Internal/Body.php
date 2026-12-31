<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Exception\InputException;
use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * Stores validated input independently of response models and HTTP state.
 * Optional top-level nulls are omitted. Nested nulls and empty maps remain intact.
 *
 * @internal
 */
abstract readonly class Body implements JsonSerializable
{
    use Redacted;

    /**
     * @var array<string, mixed>
     */
    private array $fields;

    /**
     * Assembles one JSON object without dropping false, zero or an empty list.
     *
     * @param array<string, mixed> $fields
     */
    protected function __construct(#[SensitiveParameter] array $fields)
    {
        $this->fields = Json::copyFields(array_filter($fields, static fn (mixed $value): bool => $value !== null));
    }

    /**
     * Exports an independent copy for composition with another request. Changing
     * a nested object in the returned view cannot alter an approved draft.
     *
     * @return array<string, mixed>
     */
    final public function fields(): array
    {
        return Json::copyFields($this->fields);
    }

    /**
     * Produces the bytes to persist alongside the operation key before dispatch.
     * Use the same limit as the configured session when overriding the default.
     *
     * @param int $maxBytes Maximum encoded payload size, including UTF-8 escapes.
     * @return string A JSON object ready to sign and transmit.
     *
     * @throws InputException If the structure, values or resulting size exceed request limits.
     */
    final public function json(int $maxBytes = Configuration::DEFAULT_MAX_REQUEST_BODY_BYTES): string
    {
        return Json::encode($this->fields, $maxBytes);
    }

    /**
     * Inspects bounded saved input while leaving the original JSON text untouched.
     *
     * @param string $json Saved request being checked before reuse.
     * @param int $maxBytes Limit applied to the original bytes, including whitespace.
     * @return stdClass A temporary view used only to validate saved financial fields.
     *
     * @throws InputException If the saved bytes cannot represent a bounded JSON object.
     */
    protected static function inspect(#[SensitiveParameter] string $json, int $maxBytes): stdClass
    {
        Json::validateObject($json, $maxBytes, $fieldCount);
        $value = json_decode($json, depth: 64);
        if (!$value instanceof stdClass) {
            throw new InputException('Expected a saved JSON object.');
        }
        if (Json::fieldCount($value) !== $fieldCount) {
            throw new InputException('Saved JSON contains duplicate field names.');
        }

        return $value;
    }
}
