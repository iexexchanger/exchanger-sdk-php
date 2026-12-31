<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Identifies one server-provided fee option by its advertised ID and scope.
 * The server remains responsible for calculating applicable charges.
 */
final readonly class Fee extends Body
{
    /**
     * Preserves an omitted scope for routes without a scoped selector.
     *
     * @param int $id Advertised option identifier, independent of the amount or fee percentage.
     * @param string|null $scope Either common or individual as returned by the pricing form.
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException When the ID is nonpositive or an explicit scope is unsupported.
     */
    public function __construct(int $id, #[SensitiveParameter] ?string $scope = null)
    {
        parent::__construct([
            'id' => Guard::positive($id),
            'scope' => $scope === null ? null : Guard::choice($scope, ['common', 'individual']),
        ]);
    }
}
