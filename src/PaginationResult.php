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
 * Serializable pagination result DTO.
 *
 * Wraps a paginator and provides a consistent serialization format
 * for API responses. Supports configurable envelope keys.
 *
 * @template T
 */
final class PaginationResult
{
    /** @var array<string, mixed> Extra metadata. */
    private array $meta = [];

    /** @var string|null Data wrapper key. */
    private ?string $wrap = 'data';

    /**
     * @param PaginatorInterface<T> $paginator
     */
    public function __construct(
        private readonly PaginatorInterface $paginator,
    ) {}

    /**
     * Set the wrapper key (null to disable).
     */
    public function withWrap(?string $wrap): self
    {
        $clone = clone $this;
        $clone->wrap = $wrap;
        return $clone;
    }

    /**
     * Add extra metadata.
     *
     * @param array<string, mixed> $meta
     */
    public function withMeta(array $meta): self
    {
        $clone = clone $this;
        $clone->meta = array_merge($clone->meta, $meta);
        return $clone;
    }

    /**
     * Serialize to array — ready for JSON encoding.
     *
     * @param (callable(T): mixed)|null $transformer Transform each item.
     *
     * @return array<string, mixed>
     */
    public function toArray(?callable $transformer = null): array
    {
        $items = $this->paginator->items();
        if ($transformer !== null) {
            $items = array_map($transformer, $items);
        }

        $paginationMeta = $this->paginator->toMeta();
        $combinedMeta = array_merge($paginationMeta, $this->meta);

        if ($this->wrap !== null) {
            return [
                $this->wrap => $items,
                'meta'      => $combinedMeta,
            ];
        }

        return $items;
    }

    /**
     * Serialize to JSON.
     *
     * @param (callable(T): mixed)|null $transformer
     *
     * @throws \JsonException
     */
    public function toJson(?callable $transformer = null, int $flags = JSON_UNESCAPED_SLASHES): string
    {
        return json_encode($this->toArray($transformer), $flags | JSON_THROW_ON_ERROR);
    }

    /**
     * Get the underlying paginator.
     *
     * @return PaginatorInterface<T>
     */
    public function getPaginator(): PaginatorInterface
    {
        return $this->paginator;
    }
}
