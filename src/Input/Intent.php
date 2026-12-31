<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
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
     * The order scope requires a nonblank reference. Whitespace is ignored
     * for this check and preserved in the signed request.
     *
     * @param string $purpose The identity or card workflow in which the upload will be consumed.
     * @param string|null $resourceType Kind of object the file will be associated with.
     * @param string|null $resourceId Reference to the selected resource, required for an order.
     * @param string|null $fieldKey Key of the upload control in the current verification form.
     * @param list<string>|null $allowedExtensions
     * @param int|null $maxBytes Requested upload cap, still subject to server restrictions.
     *
     * @throws InputException For a missing order reference, invalid field limits, an unsupported purpose or a cap below 1024 bytes.
     */
    public function __construct(
        #[SensitiveParameter] string $purpose,
        #[SensitiveParameter] ?string $resourceType = null,
        #[SensitiveParameter] ?string $resourceId = null,
        #[SensitiveParameter] ?string $fieldKey = null,
        #[SensitiveParameter] ?array $allowedExtensions = null,
        ?int $maxBytes = null,
    ) {
        if ($maxBytes !== null && $maxBytes < 1024) {
            throw new InputException('The upload limit must be at least 1024 bytes.');
        }
        if (trim($resourceType ?? '') === 'order' && trim($resourceId ?? '') === '') {
            throw new InputException('An order upload requires a resource identifier.');
        }
        parent::__construct([
            'purpose' => Guard::choice($purpose, ['identity_verification', 'card_verification']),
            'resource_type' => Guard::optionalText($resourceType, 64),
            'resource_id' => Guard::optionalText($resourceId, 128),
            'field_key' => Guard::optionalText($fieldKey, 128),
            'allowed_extensions' => $allowedExtensions === null ? null : Guard::strings($allowedExtensions, maximumLength: 16),
            'max_bytes' => $maxBytes,
        ]);
    }
}
