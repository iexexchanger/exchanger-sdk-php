<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use Generator;
use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Metadata;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Page;
use IEXExchanger\Sdk\Response;
use SensitiveParameter;
use stdClass;

/**
 * Drives bounded list traversal with no speculative requests.
 * Each response must correspond to the requested position before it is yielded.
 *
 * @internal
 */
final class Traversal
{
    /**
     * Tracks the effective page size and cursor order for one iterator. A saved
     * token can supply its own direction when the caller did not select one.
     *
     * @param int|null $size Requested or first reported page size.
     * @param string|null $cursorSort Selected ID order or null for a server decision.
     */
    private function __construct(private ?int $size, private ?string $cursorSort)
    {
    }

    /**
     * Tracks every consumed cursor within the caller's request budget.
     * Breaking out of the iterator immediately prevents any further requests.
     *
     * @template T
     * @param callable(Page, ?Options): Response<list<T>> $fetch
     * @param int $maxPages Upper bound on requests even if every page advertises more results.
     * @param Page|null $query First position and filters to preserve throughout the traversal.
     * @param Options|null $options Call settings reused when requesting subsequent pages.
     * @return Generator<int, Response<list<T>>, void, void>
     *
     * @throws InputException When the caller supplies a nonpositive request budget.
     * @throws ProtocolException When continuation metadata is contradictory or a cursor repeats.
     */
    public static function pages(
        #[SensitiveParameter] callable $fetch,
        int $maxPages,
        #[SensitiveParameter] ?Page $query,
        #[SensitiveParameter] ?Options $options,
    ): Generator {
        if ($maxPages < 1) {
            throw new InputException('The page budget must be positive.');
        }
        $query ??= new Page();
        $defaultSort = $query->cursorMode && $query->token === null ? '-id' : null;
        $traversal = new self($query->perPage, $query->sort ?? $defaultSort);
        $seen = [];
        for ($index = 0; $index < $maxPages; $index++) {
            if ($query->token !== null) {
                $seen[$query->token] = true;
            }
            $response = $fetch($query, $options);
            $next = $traversal->continuation($query, $response->meta, count($response->data));
            if (is_string($next) && isset($seen[$next])) {
                throw new ProtocolException('The server returned a repeated cursor.', $response->meta);
            }

            yield $response;
            if ($next === null) {
                return;
            }
            $query = $query->advance($next);
        }
    }

    /**
     * Checks page capacity independently of continuation mode and verifies
     * that the server has not silently switched from cursor to numbered pages.
     *
     * @param Page $query Position sent with the last list request.
     * @param Metadata $meta Envelope metadata returned for that position.
     * @param int $count Number of decoded items on the current page.
     * @return int|string|null Next page number, cursor token or null at the end.
     *
     * @throws ProtocolException If the position, size or continuation flag contradicts the request.
     */
    private function continuation(
        #[SensitiveParameter] Page $query,
        #[SensitiveParameter] Metadata $meta,
        int $count,
    ): int|string|null {
        $page = $meta->pagination;
        $expected = $query->cursorMode ? 'cursor' : 'page';
        if ($page === null || ($page->mode ?? null) !== $expected || !is_bool($page->has_more ?? null)) {
            throw new ProtocolException('Missing or inconsistent pagination metadata.', $meta);
        }
        $size = $page->per_page ?? null;
        if (!is_int($size) || $size < 1 || $size > Page::MAX_SIZE || $count > $size
            || ($this->size !== null && $this->size !== $size)) {
            throw new ProtocolException('Unexpected response page size.', $meta);
        }
        $this->size = $size;

        if ($query->cursorMode) {
            return $this->cursor($query, $meta, $page);
        }

        $current = $query->page ?? 1;
        if (($page->current_page ?? null) !== $current || ($current === PHP_INT_MAX && $page->has_more)) {
            throw new ProtocolException('Unexpected response page number.', $meta);
        }
        $last = $page->last_page ?? null;
        if (!is_int($last) || $last < 1 || $page->has_more !== ($current < $last)) {
            throw new ProtocolException('Invalid final page number.', $meta);
        }

        return $page->has_more ? $current + 1 : null;
    }

    /**
     * Compares the echoed cursor byte for byte and checks the effective order
     * against the traversal and any separate envelope sort. First and terminal
     * positions require explicit nulls so an incomplete reply cannot end an export.
     *
     * @param Page $query Current cursor and sort order to compare with the server’s continuation.
     * @param Metadata $meta Context for reporting inconsistent cursor metadata.
     * @param stdClass $page Decoded pagination section containing the next token and completion flag.
     * @return string|null The exact continuation token or null on a terminal page.
     *
     * @throws ProtocolException If a token is missing, unexpected or does not match the request.
     */
    private function cursor(
        #[SensitiveParameter] Page $query,
        #[SensitiveParameter] Metadata $meta,
        #[SensitiveParameter] stdClass $page,
    ): ?string {
        if (!property_exists($page, 'cursor') || $page->cursor !== $query->token) {
            throw new ProtocolException('Unexpected cursor position.', $meta);
        }
        $sort = $page->sort ?? null;
        if (!in_array($sort, [['id'], ['-id']], true)
            || ($this->cursorSort !== null && $sort !== [$this->cursorSort])
            || (property_exists($meta->raw, 'sort') && $meta->raw->sort !== $sort)) {
            throw new ProtocolException('Unexpected cursor sort order.', $meta);
        }
        $this->cursorSort = $sort[0];

        if (!property_exists($page, 'next_cursor')) {
            throw new ProtocolException('Missing continuation cursor.', $meta);
        }
        $next = $page->next_cursor;
        if (!$page->has_more && $next === null) {
            return null;
        }
        if (!$page->has_more || !is_string($next) || $next === '') {
            throw new ProtocolException('Invalid continuation cursor.', $meta);
        }

        return $next;
    }
}
