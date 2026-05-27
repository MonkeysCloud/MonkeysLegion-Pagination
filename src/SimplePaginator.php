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
 * Simple paginator — no total count required.
 *
 * Useful when the total count is expensive to compute.
 * Only knows if there are more items (fetches perPage + 1 items).
 *
 * Equivalent to Laravel's `Paginator` (not `LengthAwarePaginator`).
 *
 * @template T
 * @implements PaginatorInterface<T>
 */
final class SimplePaginator implements PaginatorInterface
{
    /** @var list<T> */
    private readonly array $itemsList;

    /** @var bool Detected by fetching perPage+1 items. */
    private readonly bool $hasNextPage;

    /**
     * @param iterable<T> $items   Items for the current page (pass perPage+1 to auto-detect).
     * @param int         $page    Current page (1-based).
     * @param int         $perPage Items per page.
     */
    public function __construct(
        iterable $items,
        private readonly int $page,
        private readonly int $perPage,
    ) {
        $list = [];
        foreach ($items as $item) {
            $list[] = $item;
        }

        // If we got more items than perPage, there's a next page
        if (count($list) > $this->perPage) {
            $this->hasNextPage = true;
            $this->itemsList = array_slice($list, 0, $this->perPage);
        } else {
            $this->hasNextPage = false;
            $this->itemsList = $list;
        }
    }

    // ── Computed Properties (PHP 8.4 hooks) ────────────────────

    /**
     * Whether there are more pages after this one.
     */
    public bool $hasMorePages {
        get => $this->hasNextPage;
    }

    /**
     * Whether there is a previous page.
     */
    public bool $hasPreviousPage {
        get => $this->page > 1;
    }

    /**
     * Current page number.
     */
    public int $currentPage {
        get => $this->page;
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
        return $this->hasNextPage;
    }

    /**
     * Total is unknown for simple pagination.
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
        return [
            'current_page' => $this->page,
            'per_page'     => $this->perPage,
            'has_more'     => $this->hasNextPage,
        ];
    }

    // ── RFC 8288 Link Headers ──────────────────────────────────

    /**
     * @return array<string, string>
     */
    public function toLinks(string $baseUrl): array
    {
        $separator = str_contains($baseUrl, '?') ? '&' : '?';
        $links = [];

        $links['first'] = "{$baseUrl}{$separator}page=1&per_page={$this->perPage}";

        if ($this->hasPreviousPage) {
            $prev = $this->page - 1;
            $links['prev'] = "{$baseUrl}{$separator}page={$prev}&per_page={$this->perPage}";
        }

        if ($this->hasNextPage) {
            $next = $this->page + 1;
            $links['next'] = "{$baseUrl}{$separator}page={$next}&per_page={$this->perPage}";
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
}
