<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Input\OrderFilter;
use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Internal\Redacted;
use JsonSerializable;
use SensitiveParameter;

/**
 * Selects a numbered page or an opaque cursor and keeps list filters stable.
 * An unspecified page starts at one without forcing a query parameter.
 */
final readonly class Page implements JsonSerializable
{
    use Redacted;

    public const int MAX_SIZE = 100;

    /**
     * @var array<string, mixed>
     */
    private array $filters;

    /**
     * Builds a list selection. Prefer cursor() when the server issues a continuation.
     *
     * @param array<string, mixed>|OrderFilter $filter
     * @param int|null $page Positive page number. Leave null for the initial server default.
     * @param int|null $perPage Requested item count, up to 100.
     * @param string|null $sort Cursor order may only use id or -id.
     * @param bool $cursorMode Selects cursor semantics even before receiving the first token.
     * @param string|null $token Opaque server token from an earlier cursor response.
     *
     * @throws InputException When modes conflict or a filter loses monetary precision.
     */
    public function __construct(
        public ?int $page = null,
        public ?int $perPage = null,
        #[SensitiveParameter] public ?string $sort = null,
        #[SensitiveParameter] array|OrderFilter $filter = [],
        public bool $cursorMode = false,
        #[SensitiveParameter] public ?string $token = null,
    ) {
        Guard::optionalId($page);
        Guard::pageSize($perPage);
        if (($cursorMode && $page !== null) || (!$cursorMode && $token !== null)) {
            throw new InputException('Page numbers cannot be combined with cursors.');
        }
        if ($cursorMode && (!in_array($sort, [null, 'id', '-id'], true) || $token === '')) {
            throw new InputException('Invalid cursor or cursor sort.');
        }
        $this->filters = self::validatedFilters($filter instanceof OrderFilter ? $filter->parameters() : $filter);
    }

    /**
     * Preserves explicit conditions, including zero and false. An empty list or
     * null would disappear during query encoding and silently widen the result.
     * Copy scalar values by value so caller references cannot change later pages.
     *
     * @param array<array-key, mixed> $filters Untrusted keys and scalar or list selections.
     * @return array<string, mixed> Validated filters reused for subsequent pages.
     *
     * @throws InputException If a filter is ambiguous or cannot be sent losslessly.
     */
    private static function validatedFilters(#[SensitiveParameter] array $filters): array
    {
        if (isset($filters['status'], $filters['status_id'])) {
            throw new InputException('Choose status keys or a status identifier.');
        }
        $validated = [];
        $remaining = 1_024;
        foreach ($filters as $name => $value) {
            // Each item requires its own query pair. Bound the copy before iterating a wide list.
            $remaining -= is_array($value) ? count($value) : 1;
            if ($remaining < 0) {
                throw new InputException('The filters exceed the query pair limit.');
            }
            if (!is_string($name) || preg_match('/\A[A-Za-z][A-Za-z0-9_]*\z/D', $name) !== 1) {
                throw new InputException('Invalid filter name.');
            }
            if (in_array($name, ['amount_min', 'amount_max', 'bonus_min', 'bonus_max'], true)
                && (!is_string($value) || preg_match('/\A-?[0-9]+(?:\.[0-9]+)?\z/D', $value) !== 1)) {
                throw new InputException('Use decimal text for monetary filters.');
            }
            if (is_array($value) && ($value === [] || !array_is_list($value))) {
                throw new InputException('A filter list must contain at least one indexed value.');
            }
            $items = [];
            foreach (is_array($value) ? $value : [$value] as $item) {
                if (!is_int($item) && !is_bool($item) && (!is_string($item) || trim($item) === '')) {
                    throw new InputException('Supply nonempty scalar filter values.');
                }
                $items[] = $item;
            }
            $validated[$name] = is_array($value) ? $items : $items[0];
        }

        return $validated;
    }

    /**
     * Starts a cursor traversal or resumes an opaque token without normalization.
     *
     * @param string|null $cursor Opaque continuation token or null to start at the first page.
     * @param int|null $perPage Desired number of records per response.
     * @param string|null $sort Order to keep fixed while following the cursor.
     * @param array<string, mixed>|OrderFilter $filter
     * @return self A cursor query that can be passed to any paginated resource.
     *
     * @throws InputException When the cursor is empty, the size is invalid or sorting is incompatible.
     */
    public static function cursor(
        #[SensitiveParameter] ?string $cursor = null,
        ?int $perPage = null,
        #[SensitiveParameter] ?string $sort = null,
        #[SensitiveParameter] array|OrderFilter $filter = [],
    ): self {
        return new self(null, $perPage, $sort, $filter, true, $cursor);
    }

    /**
     * Exports the selection for final encoding, omitting absent values on the wire.
     *
     * @return array<string, mixed>
     */
    public function parameters(): array
    {
        return [
            'page' => $this->page,
            'per_page' => $this->perPage,
            'sort' => $this->sort,
            'pagination' => $this->cursorMode ? 'cursor' : null,
            'cursor' => $this->token,
            'filter' => $this->filters,
        ];
    }

    /**
     * Carries the same filters and sort to an already validated continuation.
     *
     * @param string|int $position Next opaque token or page number from validated metadata.
     *
     * @internal
     * @return self A new selection. The source query remains reusable for a separate traversal.
     */
    public function advance(#[SensitiveParameter] string|int $position): self
    {
        if (is_string($position)) {
            return self::cursor($position, $this->perPage, $this->sort, $this->filters);
        }

        return new self($position, $this->perPage, $this->sort, $this->filters);
    }
}
