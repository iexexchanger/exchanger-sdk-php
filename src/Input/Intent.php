<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Requests a one-time upload slot for an identity document or card photo.
 * Scope it to the resource and form field indicated by the server.
 */
final readonly class Intent extends Body
{
    /**
     * Limits file type and size when the published form specifies restrictions.
     *
     * @param string $purpose The identity or card workflow in which the upload will be consumed.
     * @param string|null $resourceType Kind of object the file will be associated with.
     * @param string|null $resourceId Reference belonging to the selected object type.
     * @param string|null $fieldKey Key of the upload control in the current verification form.
     * @param list<string>|null $allowedExtensions
     * @param int|null $maxBytes Requested upload cap, still subject to server restrictions.
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException If the purpose is unsupported, the extension list is malformed or the cap is nonpositive.
     */
    public function __construct(
        #[SensitiveParameter] string $purpose,
        #[SensitiveParameter] ?string $resourceType = null,
        #[SensitiveParameter] ?string $resourceId = null,
        #[SensitiveParameter] ?string $fieldKey = null,
        #[SensitiveParameter] ?array $allowedExtensions = null,
        ?int $maxBytes = null,
    ) {
        parent::__construct([
            'purpose' => Guard::choice($purpose, ['identity_verification', 'card_verification']),
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'field_key' => $fieldKey,
            'allowed_extensions' => $allowedExtensions === null ? null : Guard::strings($allowedExtensions),
            'max_bytes' => Guard::optionalId($maxBytes),
        ]);
    }
}
