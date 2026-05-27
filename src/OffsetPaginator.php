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
 * Offset-based (traditional) paginator.
 *
 * Knows the total count of items, current page, per-page size,
 * and computes last page, has_more, from/to indices.
 *
 * Superior to Laravel's `LengthAwarePaginator`:
 * - PHP 8.4 property hooks (no magic getters)
 * - Built-in RFC 8288 Link header generation
 * - JSON:API-ready links
 * - ORM-agnostic — works with any array/iterable
 *
 * @template T
 * @implements PaginatorInterface<T>
 */
final class OffsetPaginator implements PaginatorInterface
{
    /** @var list<T> */
    private readonly array $itemsList;

    /**
     * @param iterable<T> $items   Items for the current page.
     * @param int         $total   Total items across all pages.
     * @param int         $page    Current page number (1-based).
     * @param int         $perPage Items per page.
     */
    public function __construct(
        iterable $items,
        private readonly int $total,
        private readonly int $page,
        private readonly int $perPage,
    ) {
        $list = [];
        foreach ($items as $item) {
            $list[] = $item;
        }
        $this->itemsList = $list;
    }

    // ── Computed Properties (PHP 8.4 hooks) ────────────────────

    /**
     * Last page number.
     */
    public int $lastPage {
        get => (int) ceil($this->total / max(1, $this->perPage));
    }

    /**
     * Whether there are more pages after this one.
     */
    public bool $hasMorePages {
        get => $this->page < $this->lastPage;
    }

    /**
     * Whether there is a previous page.
     */
    public bool $hasPreviousPage {
        get => $this->page > 1;
    }

    /**
     * First item index on this page (1-based).
     */
    public int $from {
        get => $this->count() > 0 ? (($this->page - 1) * $this->perPage) + 1 : 0;
    }

    /**
     * Last item index on this page (1-based).
     */
    public int $to {
        get => $this->count() > 0 ? $this->from + $this->count() - 1 : 0;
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
        return $this->hasMorePages;
    }

    public function total(): ?int
    {
        return $this->total;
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
            'last_page'    => $this->lastPage,
            'per_page'     => $this->perPage,
            'total'        => $this->total,
            'from'         => $this->from,
            'to'           => $this->to,
            'has_more'     => $this->hasMorePages,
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
        $links['last']  = "{$baseUrl}{$separator}page={$this->lastPage}&per_page={$this->perPage}";

        if ($this->hasPreviousPage) {
            $prev = $this->page - 1;
            $links['prev'] = "{$baseUrl}{$separator}page={$prev}&per_page={$this->perPage}";
        }

        if ($this->hasMorePages) {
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

    // ── JSON:API Links ─────────────────────────────────────────

    /**
     * Generate JSON:API `links` object.
     *
     * @return array<string, string|null>
     */
    public function toJsonApiLinks(string $baseUrl): array
    {
        $separator = str_contains($baseUrl, '?') ? '&' : '?';

        return [
            'self'  => "{$baseUrl}{$separator}page[number]={$this->page}&page[size]={$this->perPage}",
            'first' => "{$baseUrl}{$separator}page[number]=1&page[size]={$this->perPage}",
            'last'  => "{$baseUrl}{$separator}page[number]={$this->lastPage}&page[size]={$this->perPage}",
            'prev'  => $this->hasPreviousPage
                ? "{$baseUrl}{$separator}page[number]=" . ($this->page - 1) . "&page[size]={$this->perPage}"
                : null,
            'next'  => $this->hasMorePages
                ? "{$baseUrl}{$separator}page[number]=" . ($this->page + 1) . "&page[size]={$this->perPage}"
                : null,
        ];
    }
}
