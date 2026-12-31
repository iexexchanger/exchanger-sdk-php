<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Internal\Record;

/**
 * Stores the installation's published JSON Schema, including custom keywords.
 *
 * Use the original document to validate the corresponding payload revision.
 *
 * @see \IEXExchanger\Sdk\Resources\Registry::publicSchema()
 * @see \IEXExchanger\Sdk\Resources\Registry::schema()
 */
final readonly class SchemaDocument extends Record
{
}
