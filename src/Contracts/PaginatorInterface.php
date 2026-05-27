<?php
declare(strict_types=1);

/**
 * MonkeysLegion Framework — Pagination Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Pagination\Contracts;

/**
 * Core paginator contract — implemented by both offset and cursor paginators.
 *
 * @template T
 */
interface PaginatorInterface
{
    /**
     * Get the items for the current page.
     *
     * @return list<T>
     */
    public function items(): array;

    /**
     * Get the number of items per page.
     */
    public function perPage(): int;

    /**
     * Whether there are more items after this page.
     */
    public function hasMore(): bool;

    /**
     * Get the total count of items (null for cursor-based).
     */
    public function total(): ?int;

    /**
     * Export pagination metadata as an associative array.
     *
     * @return array<string, mixed>
     */
    public function toMeta(): array;

    /**
     * Generate RFC 8288 Link header values.
     *
     * @param string $baseUrl The base URL for pagination links.
     *
     * @return array<string, string> Map of rel => URI.
     */
    public function toLinks(string $baseUrl): array;

    /**
     * Generate the RFC 8288 Link header string.
     *
     * @param string $baseUrl The base URL for pagination links.
     */
    public function toLinkHeader(string $baseUrl): string;

    /**
     * Get the count of items on this page.
     */
    public function count(): int;
}
