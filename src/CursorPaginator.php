<?php
declare(strict_types=1);

/**
 * MonkeysLegion Framework — Pagination Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Pagination;

use MonkeysLegion\Pagination\Contracts\PaginatorInterface;

/**
 * Cursor-based (keyset) paginator.
 *
 * Superior to offset pagination for large datasets:
 * - No `OFFSET` queries (O(1) vs O(n))
 * - No `COUNT(*)` needed
 * - Consistent results with concurrent inserts/deletes
 *
 * Superior to Laravel's `CursorPaginator`:
 * - PHP 8.4 property hooks
 * - Built-in RFC 8288 Link headers
 * - Bidirectional cursor support
 * - ORM-agnostic — works with any data source
 *
 * @template T
 * @implements PaginatorInterface<T>
 */
final class CursorPaginator implements PaginatorInterface
{
    /** @var list<T> */
    private readonly array $itemsList;

    /**
     * @param iterable<T> $items          Items for the current page.
     * @param int         $perPage        Items per page.
     * @param string|null $cursor         Current cursor value (null = first page).
     * @param string|null $nextCursor     Cursor for the next page (null = no more).
     * @param string|null $previousCursor Cursor for the previous page.
     */
    public function __construct(
        iterable $items,
        private readonly int $perPage,
        private readonly ?string $cursor = null,
        private readonly ?string $nextCursor = null,
        private readonly ?string $previousCursor = null,
    ) {
        $list = [];
        foreach ($items as $item) {
            $list[] = $item;
        }
        $this->itemsList = $list;
    }

    // ── Computed Properties (PHP 8.4 hooks) ────────────────────

    /**
     * Whether there are more items after this page.
     */
    public bool $hasMorePages {
        get => $this->nextCursor !== null;
    }

    /**
     * Whether there is a previous page.
     */
    public bool $hasPreviousPage {
        get => $this->previousCursor !== null;
    }

    /**
     * Whether this is the first page (no cursor provided).
     */
    public bool $isFirstPage {
        get => $this->cursor === null;
    }

    // ── PaginatorInterface ─────────────────────────────────────

    /** @return list<T> */
    public function items(): array
    {
        return $this->itemsList;
    }

    public function perPage(): int
    {
        return $this->perPage;
    }

    public function hasMore(): bool
    {
        return $this->hasMorePages;
    }

    /**
     * Total is unknown for cursor pagination.
     */
    public function total(): ?int
    {
        return null;
    }

    public function count(): int
    {
        return count($this->itemsList);
    }

    // ── Metadata ───────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    public function toMeta(): array
    {
        $meta = [
            'per_page' => $this->perPage,
            'has_more' => $this->hasMorePages,
        ];

        if ($this->cursor !== null) {
            $meta['cursor'] = $this->cursor;
        }
        if ($this->nextCursor !== null) {
            $meta['next_cursor'] = $this->nextCursor;
        }
        if ($this->previousCursor !== null) {
            $meta['previous_cursor'] = $this->previousCursor;
        }

        return $meta;
    }

    // ── RFC 8288 Link Headers ──────────────────────────────────

    /**
     * @return array<string, string>
     */
    public function toLinks(string $baseUrl): array
    {
        $separator = str_contains($baseUrl, '?') ? '&' : '?';
        $links = [];

        if ($this->nextCursor !== null) {
            $encoded = urlencode($this->nextCursor);
            $links['next'] = "{$baseUrl}{$separator}cursor={$encoded}&per_page={$this->perPage}";
        }

        if ($this->previousCursor !== null) {
            $encoded = urlencode($this->previousCursor);
            $links['prev'] = "{$baseUrl}{$separator}cursor={$encoded}&per_page={$this->perPage}&direction=prev";
        }

        return $links;
    }

    public function toLinkHeader(string $baseUrl): string
    {
        $parts = [];
        foreach ($this->toLinks($baseUrl) as $rel => $uri) {
            $parts[] = "<{$uri}>; rel=\"{$rel}\"";
        }
        return implode(', ', $parts);
    }

    // ── JSON:API Links ─────────────────────────────────────────

    /**
     * Generate JSON:API `links` object for cursor pagination.
     *
     * @return array<string, string|null>
     */
    public function toJsonApiLinks(string $baseUrl): array
    {
        $separator = str_contains($baseUrl, '?') ? '&' : '?';

        return [
            'self'  => $this->cursor !== null
                ? "{$baseUrl}{$separator}page[after]=" . urlencode($this->cursor) . "&page[size]={$this->perPage}"
                : "{$baseUrl}{$separator}page[size]={$this->perPage}",
            'first' => "{$baseUrl}{$separator}page[size]={$this->perPage}",
            'prev'  => $this->previousCursor !== null
                ? "{$baseUrl}{$separator}page[before]=" . urlencode($this->previousCursor) . "&page[size]={$this->perPage}"
                : null,
            'next'  => $this->nextCursor !== null
                ? "{$baseUrl}{$separator}page[after]=" . urlencode($this->nextCursor) . "&page[size]={$this->perPage}"
                : null,
        ];
    }

    // ── Cursor Accessors ───────────────────────────────────────

    /**
     * Get the current cursor value.
     */
    public function getCursor(): ?string
    {
        return $this->cursor;
    }

    /**
     * Get the next page cursor.
     */
    public function getNextCursor(): ?string
    {
        return $this->nextCursor;
    }

    /**
     * Get the previous page cursor.
     */
    public function getPreviousCursor(): ?string
    {
        return $this->previousCursor;
    }
}
